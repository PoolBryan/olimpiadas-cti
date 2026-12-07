<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Gender;
use App\Models\Person;
use App\Models\System\Course;
use App\Models\System\Enrollment;
use App\Models\System\Period;
use App\Models\System\Student;
use App\Traits\FilesServerTrait;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class SyncEnrollmentController extends Controller
{
    use FilesServerTrait;

    /* =============================================
       POST /api/sync/matriculados
       Recibe los matriculados de una apertura de curso desde el
       sistema externo (CI3) y los inscribe en el curso correspondiente
       (courses.code = codigo_curso) dentro del periodo activo.

       Body esperado:
       {
         "codigo_curso": "568",
         "matriculados": [
           { "dni": "12345678", "idsexo": 1, "celular": "987 654 321" }
         ]
       }

       Por cada matriculado:
       - Si el DNI no existe en personas → se reporta en "not_found", se omite.
       - Si la persona existe pero le falta género o celular, se completan
         con lo recibido (sin sobrescribir datos que ya tenía). El celular
         siempre se guarda sin espacios.
       - Si la persona no tiene un Student asociado, se crea uno.
       - Si ya está inscrito en ese curso+periodo → se reporta en
         "already_enrolled" (no se duplica la matrícula).
       - Caso contrario, se crea la matrícula.
       - En ambos casos (recién inscrito o ya inscrito) se genera/regenera
         el carné del estudiante, igual que en la inscripción manual, para
         que siempre refleje sus cursos activos actuales.
    ============================================= */
    public function syncMatriculados(Request $request)
    {
        $validated = $request->validate([
            'codigo_curso'           => ['required', 'string'],
            'matriculados'           => ['required', 'array', 'min:1'],
            'matriculados.*.dni'     => ['required', 'string'],
            'matriculados.*.idsexo'  => ['nullable'],
            'matriculados.*.celular' => ['nullable', 'string'],
        ]);

        ini_set('memory_limit', '1024M');
        set_time_limit(0);

        $course = Course::where('code', $validated['codigo_curso'])
            ->where('status', 'A')
            ->first();

        if (!$course) {
            return response()->json([
                'success' => false,
                'message' => "No se encontró un curso activo con código '{$validated['codigo_curso']}'.",
            ], 404);
        }

        $period = Period::where('is_active', true)->first();

        if (!$period) {
            return response()->json([
                'success' => false,
                'message' => 'No hay un periodo activo para matricular.',
            ], 404);
        }

        $summary = [
            'enrolled'         => [],
            'already_enrolled' => [],
            'not_found'        => [],
            'failed'           => [],
            'carnet_failed'    => [],
        ];

        foreach ($validated['matriculados'] as $row) {
            $dni = trim((string) ($row['dni'] ?? ''));

            if ($dni === '') {
                continue;
            }

            try {
                $result = DB::transaction(function () use ($dni, $row, $course, $period) {
                    $person = Person::where('identify_number', $dni)->first();

                    if (!$person) {
                        return ['outcome' => 'not_found', 'student' => null];
                    }

                    // ── Completar datos faltantes (sin sobrescribir lo existente) ──
                    $personUpdates = [];

                    if (empty($person->codgender) && !empty($row['idsexo'])) {
                        $gender = Gender::find((int) $row['idsexo']);
                        if ($gender) {
                            $personUpdates['codgender'] = $gender->codgender;
                        }
                    }

                    if (empty($person->phone) && !empty($row['celular'])) {
                        // El celular siempre se guarda sin espacios
                        $personUpdates['phone'] = preg_replace('/\s+/', '', (string) $row['celular']);
                    }

                    if (!empty($personUpdates)) {
                        $person->update($personUpdates);
                    }

                    // ── Estudiante asociado a la persona (crearlo si no existe) ──
                    $student = Student::with('person')->where('codperson', $person->codperson)->first();

                    if (!$student) {
                        $student = Student::create([
                            'codperson' => $person->codperson,
                        ]);
                        $student->setRelation('person', $person);
                    }

                    // ── Matrícula: si ya existe en este curso+periodo, se omite ──
                    $alreadyEnrolled = Enrollment::where('codstudent', $student->codstudent)
                        ->where('codcourse', $course->codcourse)
                        ->where('codperiod', $period->codperiod)
                        ->exists();

                    if ($alreadyEnrolled) {
                        return ['outcome' => 'already_enrolled', 'student' => $student];
                    }

                    Enrollment::create([
                        'codstudent' => $student->codstudent,
                        'codcourse'  => $course->codcourse,
                        'codperiod'  => $period->codperiod,
                    ]);

                    return ['outcome' => 'enrolled', 'student' => $student];
                });

                $summary[$result['outcome']][] = $dni;

                // ── Generar/regenerar el carné (fuera de la transacción,
                //    igual que en la inscripción manual: si falla, la
                //    matrícula ya quedó guardada, solo se reporta aparte) ──
                if ($result['student'] && in_array($result['outcome'], ['enrolled', 'already_enrolled'], true)) {
                    try {
                        $this->regenerateStudentCarnet($result['student']);
                    } catch (\Exception $e) {
                        Log::warning('[SYNC MATRICULADOS] Falló el carné', [
                            'dni'   => $dni,
                            'error' => $e->getMessage(),
                        ]);
                        $summary['carnet_failed'][] = ['dni' => $dni, 'reason' => $e->getMessage()];
                    }
                }
            } catch (\Exception $e) {
                Log::error('[SYNC MATRICULADOS]', ['dni' => $dni, 'error' => $e->getMessage()]);
                $summary['failed'][] = ['dni' => $dni, 'reason' => $e->getMessage()];
            }
        }

        // Lista plana de los DNI que NO quedaron matriculados (no existen
        // en personas, o fallaron al inscribir), para que el sistema
        // externo pueda validar directamente contra lo que envió, sin
        // tener que inspeccionar cada bucket por separado.
        $summary['dni_no_sincronizados'] = array_values(array_unique(array_merge(
            $summary['not_found'],
            array_column($summary['failed'], 'dni')
        )));

        return response()->json([
            'success' => true,
            'message' => sprintf(
                '%d matriculados, %d ya estaban inscritos, %d DNI no encontrados, %d con error, %d con error de carné.',
                count($summary['enrolled']),
                count($summary['already_enrolled']),
                count($summary['not_found']),
                count($summary['failed']),
                count($summary['carnet_failed'])
            ),
            'data' => $summary,
        ]);
    }

    /* =============================================
       Regenera el carné del estudiante con TODOS sus cursos activos
       (mismo criterio que EnrollmentController::store()).
    ============================================= */
    private function regenerateStudentCarnet(Student $student): void
    {
        $student->loadMissing('person');

        $enrollments = Enrollment::with(['course', 'period'])
            ->where('codstudent', $student->codstudent)
            ->whereHas('course', fn($q) => $q->where('status', 'A'))
            ->get();

        if ($student->carnet) {
            $this->deleteFile($student->carnet, $student->carnet_server);
        }

        $carnet = $this->generateCarnetImage($student, $enrollments);

        $student->update([
            'carnet'        => $carnet['path'],
            'carnet_server' => $carnet['server'],
        ]);
    }

    /* =============================================
       GENERACIÓN DE LA IMAGEN DEL CARNÉ
       (copia del mismo método privado de EnrollmentController, para no
       tocar ese controlador ya en producción — misma plantilla y
       coordenadas: public/img/carnet_template.png, 638×1004 px).
    ============================================= */
    private function generateCarnetImage(Student $student, \Illuminate\Support\Collection $enrollments): array
    {
        if (!$student->person) {
            throw new \Exception('El estudiante no tiene persona asociada');
        }

        $template = public_path('img/carnet_template.png');
        if (!file_exists($template)) {
            throw new \Exception('No existe la plantilla de carné');
        }

        $tempDir = storage_path('app/temp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $manager     = new ImageManager(new Driver());
        $img         = $manager->read($template);   // 638 × 1004 px
        $fontBold    = resource_path('fonts/Roboto-Bold.ttf');
        $fontRegular = resource_path('fonts/Roboto-Regular.ttf');

        // ── 1. FOTO ──────────────────────────────────
        if ($student->person->photo) {
            try {
                $photoUrl = $student->person->photo_url;
                if (!str_starts_with($photoUrl, 'http')) {
                    $photoUrl = url($photoUrl);
                }
                $photoPath = $this->downloadTempImage($photoUrl);
                $img->place(
                    $manager->read($photoPath)->cover(227, 285),
                    'top-left',
                    203,
                    205
                );
                @unlink($photoPath);
            } catch (\Exception $e) {
                Log::warning('No se pudo insertar foto', [
                    'error' => $e->getMessage(),
                    'url'   => $student->person->photo_url,
                ]);
            }
        } else {
            $gender      = Gender::find($student->person->codgender);
            $genderShort = $gender ? $gender->name_short : 'M';
            $defaultImg  = $genderShort === 'F' ? 'woman_student.png' : 'man_student.png';
            $defaultPath = public_path('img/' . $defaultImg);

            if (file_exists($defaultPath)) {
                $img->place(
                    $manager->read($defaultPath)->cover(227, 285),
                    'top-left',
                    203,
                    205
                );
            }
        }

        // ── 2. DNI ───────────────────────────────────
        $dni = (string) $student->person->identify_number;

        // ── 3. DATOS (caja blanca) ───────────────────
        $firstname = mb_strtoupper(data_get($student, 'person.firstname', ''), 'UTF-8');
        $lastname  = mb_strtoupper(trim(
            data_get($student, 'person.lastname_father', '') . ' ' .
                data_get($student, 'person.lastname_mom',    '')
        ), 'UTF-8');
        $phone = data_get($student, 'person.phone', '—');

        $img->text('NOMBRES:', 115, 581, function ($f) use ($fontBold) {
            $f->filename($fontBold);
            $f->size(19);
            $f->color('#1a1a2e');
            $f->valign('left');
        });

        $img->text($firstname, 216, 574, function ($f) use ($fontRegular) {
            $f->filename($fontRegular);
            $f->size(19);
            $f->color('#1a1a2e');
            $f->valign('middle');
        });

        $img->text('APELLIDOS:', 115, 613, function ($f) use ($fontBold) {
            $f->filename($fontBold);
            $f->size(19);
            $f->color('#1a1a2e');
            $f->valign('left');
        });

        $img->text($lastname, 226, 606, function ($f) use ($fontRegular) {
            $f->filename($fontRegular);
            $f->size(19);
            $f->color('#1a1a2e');
            $f->valign('middle');
        });

        $img->text('CONTACTO:', 115, 646, function ($f) use ($fontBold) {
            $f->filename($fontBold);
            $f->size(19);
            $f->color('#1a1a2e');
            $f->valign('left');
        });

        $img->text($phone, 220, 638.5, function ($f) use ($fontRegular) {
            $f->filename($fontRegular);
            $f->size(19);
            $f->color('#1a1a2e');
            $f->valign('middle');
        });

        // ── 5. QR ────────────────────────────────────
        $qrTempPath = $this->generateQrTemp($student);
        if ($qrTempPath && file_exists($qrTempPath)) {
            $img->place(
                $manager->read($qrTempPath)->resize(145, 145),
                'top-left',
                395,
                710
            );
            @unlink($qrTempPath);
        }

        $width = $img->width();
        $centerX = $width / 2;

        $img->text('FOTOCHECK PERSONAL E INTRASFERIBLE', $centerX, 915, function ($f) use ($fontRegular) {
            $f->filename($fontRegular);
            $f->size(17);
            $f->color('#2f2f2f');
            $f->align('center');
        });

        $img->text('USO EXCLUSIVO PARA FINES ACADÉMICOS', $centerX, 935, function ($f) use ($fontBold) {
            $f->filename($fontBold);
            $f->size(17);
            $f->color('#2f2f2f');
            $f->align('center');
        });

        // ── 6. GUARDAR → SUBIR → LIMPIAR ─────────────
        $filename = $dni . '_carnet.webp';
        $tempPath = $tempDir . '/' . $filename;

        $img->toWebp(85)->save($tempPath);

        try {
            $upload = $this->uploadFile($tempPath, ['folder' => 'olympic_carnets'], $filename);
        } finally {
            @unlink($tempPath);
        }

        return $upload;
    }

    private function generateQrTemp(Student $student): ?string
    {
        try {
            $tempDir = storage_path('app/temp');
            if (!file_exists($tempDir)) {
                mkdir($tempDir, 0755, true);
            }

            $tempPath = $tempDir . '/qr_' . $student->codstudent . '_' . uniqid() . '.png';

            $qrCode = new QrCode(
                data: (string) $student->person->identify_number,
                encoding: new Encoding('UTF-8'),
                errorCorrectionLevel: ErrorCorrectionLevel::High,
                size: 350,
                margin: 10
            );

            (new PngWriter())->write($qrCode)->saveToFile($tempPath);

            return $tempPath;
        } catch (\Exception $e) {
            Log::error('Error generando QR', [
                'student_id' => $student->codstudent,
                'error'      => $e->getMessage(),
            ]);
            return null;
        }
    }

    private function downloadTempImage(string $url): string
    {
        $tempDir = storage_path('app/temp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $ext      = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
        $tempPath = $tempDir . '/img_' . uniqid() . '.' . $ext;

        $body = Http::withoutVerifying()->timeout(15)->get($url)->body();
        if (empty($body)) {
            throw new \Exception('No se pudo descargar la imagen: ' . $url);
        }

        file_put_contents($tempPath, $body);
        return $tempPath;
    }
}
