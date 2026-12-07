<?php

namespace App\Http\Controllers;

use App\Exports\EnrollmentExport;
use App\Models\System\Student;
use App\Models\System\Enrollment;
use App\Models\System\Period;
use App\Models\System\Course;
use App\Exports\StudentExport;
use App\Models\Audit\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Traits\FilesServerTrait;

class EnrollmentController extends Controller
{

    use FilesServerTrait;

    protected int $perPage = 10;
    protected array $extend;

    public function __construct()
    {
        $this->middleware('module.permission:listar')->only('index');
        $this->middleware('module.permission:editar')->only('form');
        $this->middleware('module.permission:crear')->only(['store', 'storeMassive']);
        $this->middleware('module.permission:eliminar')->only('destroy');

        $this->extend = [
            'title'      => 'Inscripciones',
            'title_form' => 'Inscripción',
            'view'       => 'list',
            'controller' => 'enrollment',
            'totalRecord' => Enrollment::count(),
        ];
    }

    // ─────────────────────────────────────────────
    // INDEX
    // ─────────────────────────────────────────────

    public function index()
    {
        return view('enrollment.list', [
            'extend'  => $this->extend,
            'periods' => Period::get(),
            'courses' => Course::where('status', 'A')->orderBy('name')->get(),
        ]);
    }

    // ─────────────────────────────────────────────
    // FORM
    // ─────────────────────────────────────────────

    public function form(Request $request, $id = null)
    {
        $id = $id ?? $request->get('id');

        // Si el ID es codstudent, tomamos su primera inscripción para obtener el periodo
        $enrollment = Enrollment::with(['student.person', 'course', 'period'])
            ->where('codstudent', $id)
            ->whereHas('course', function ($q) {
                $q->where('status', 'A');
            })
            // ->whereHas('period', function ($q) {
            //     $q->where('is_active', true);
            // })
            ->first();

        $this->extend['view'] = 'form';

        $courses = Course::where('status', 'A')->orderBy('name')->get();

        $selectedCourses = $enrollment
            ? Enrollment::where('codstudent', $enrollment->codstudent)
            ->where('codperiod', $enrollment->codperiod)
            ->pluck('codcourse')
            ->toArray()
            : [];

        $coursesJson = $courses->map(function ($c) {
            return [
                'code'   => $c->codcourse,
                'label'  => $c->code . ' — ' . $c->name,
                'search' => strtolower($c->code . ' ' . $c->name),
            ];
        });

        return view('enrollment.form', [
            'extend'          => $this->extend,
            // La SPA busca estudiantes con /search; solo Blade necesita la lista completa
            'students'        => $request->is('api/*') ? [] : Student::with('person')->orderByDesc('codstudent')->get(),
            'courses'         => $courses,
            'periods'         => Period::orderByDesc('codperiod')->get(),
            'enrollment'      => $enrollment,
            'redirect'        => $request->get('redirect'),
            'selectedCourses' => $selectedCourses,
            'coursesJson'     => $coursesJson,
        ]);
    }

    public function search(Request $request)
    {
        $keyword = $request->input('keyword', '');

        $query = Student::with('person')->orderByDesc('codstudent');

        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->where('codstudent', 'ILIKE', "%{$keyword}%")
                    ->orWhereHas(
                        'person',
                        fn($p) => $p
                            ->where('firstname',        'ILIKE', "%{$keyword}%")
                            ->orWhere('lastname_father', 'ILIKE', "%{$keyword}%")
                            ->orWhere('lastname_mom',    'ILIKE', "%{$keyword}%")
                            ->orWhere('identify_number', 'ILIKE', "%{$keyword}%")
                    );
            });
        }

        $total = (clone $query)->count();
        $data  = $query->limit($this->perPage)->get();

        return response()->json([
            'success' => true,
            'data'    => $data,
            'total'   => $total,
            'keyword' => $keyword,
        ]);
    }

    public function exportPdf(Request $request)
    {
        $query = Student::with([
            'person',
            'enrollments.course',
            'enrollments.period',
        ]);

        if ($request->codperiod) {
            $query->whereHas(
                'enrollments',
                fn($q) =>
                $q->where('codperiod', $request->codperiod)
            );
        }

        if ($request->codcourse) {
            $query->whereHas(
                'enrollments',
                fn($q) =>
                $q->where('codcourse', $request->codcourse)
            );
        }

        if ($request->keyword) {
            $kw = $request->keyword;
            $query->whereHas(
                'person',
                fn($p) =>
                $p->where('firstname',      'ILIKE', "%{$kw}%")
                    ->orWhere('lastname_father', 'ILIKE', "%{$kw}%")
                    ->orWhere('lastname_mom',    'ILIKE', "%{$kw}%")
                    ->orWhere('identify_number', 'ILIKE', "%{$kw}%")
            );
        }

        $students = $query->orderBy('codstudent')->get();

        // Info del curso y periodo para el encabezado
        $courseInfo = $request->codcourse
            ? Course::find($request->codcourse)
            : null;

        $periodInfo = $request->codperiod
            ? Period::find($request->codperiod)
            : null;

        $logoPath   = public_path('img/logo_unsm.png');
        $logoUniversityBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $logoCTiPath = public_path('img/logo_cti.png');
        $logoCTiBase64 = file_exists($logoCTiPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoCTiPath))
            : null;

        // Convertir fotos a base64
        $students->each(function ($student) {
            if (!$student->person) return;

            $photoUrl = $student->person->photo_url;

            // Si es un asset local (fallback sin foto)
            if (str_starts_with($photoUrl, asset(''))) {
                $localPath = public_path(str_replace(asset(''), '', $photoUrl));
                $student->person->photo_b64 = file_exists($localPath)
                    ? 'data:image/webp;base64,' . base64_encode(file_get_contents($localPath))
                    : null;
                return;
            }

            // Si es URL remota
            try {
                $response = Http::timeout(10)->get($photoUrl);
                if ($response->successful()) {
                    $mime = $response->header('Content-Type') ?? 'image/jpeg';
                    $student->person->photo_b64 = "data:{$mime};base64," . base64_encode($response->body());
                } else {
                    $student->person->photo_b64 = null;
                }
            } catch (\Exception $e) {
                $student->person->photo_b64 = null;
            }
        });

        // Fuentes OpenSans
        $fontRegular   = public_path('fonts/MonaSans-Regular.ttf');
        $fontBold      = public_path('fonts/MonaSans-Bold.ttf');
        $fontExtraBold = public_path('fonts/MonaSans-ExtraBold.ttf');

        // Fuentes Roboto
        $fontRobotoRegular   = public_path('fonts/Roboto-Regular.ttf');
        $fontRobotoBold      = public_path('fonts/Roboto-Bold.ttf');
        $fontRobotoExtraBold = public_path('fonts/Roboto-ExtraBold.ttf');


        $fontRegularB64   = file_exists($fontRegular)   ? base64_encode(file_get_contents($fontRegular))   : null;
        $fontBoldB64      = file_exists($fontBold)       ? base64_encode(file_get_contents($fontBold))       : null;
        $fontExtraBoldB64 = file_exists($fontExtraBold) ? base64_encode(file_get_contents($fontExtraBold)) : null;


        $fontRobotoRegularB64   = file_exists($fontRobotoRegular)   ? base64_encode(file_get_contents($fontRobotoRegular))   : null;
        $fontRobotoBoldB64      = file_exists($fontRobotoBold)       ? base64_encode(file_get_contents($fontRobotoBold))       : null;
        $fontRobotoExtraBoldB64 = file_exists($fontRobotoExtraBold) ? base64_encode(file_get_contents($fontRobotoExtraBold)) : null;

        $pdf = Pdf::loadView('enrollment.export-pdf', compact(
            'students',
            'courseInfo',
            'periodInfo',
            'logoUniversityBase64',
            'logoCTiBase64',
            'fontRegularB64',
            'fontBoldB64',
            'fontExtraBoldB64',
            'fontRobotoRegularB64',
            'fontRobotoBoldB64',
            'fontRobotoExtraBoldB64'
        ))->setPaper('a4', 'portrait');

        $filename = 'Matriculados - ' .  $courseInfo->name . '.pdf';

        return $pdf->download($filename);
    }

    public function exportExcel(Request $request)
    {
        $course = Course::find($request->query('codcourse'));

        $courseName = $course
            ?  $course->name
            : 'GENERAL';

        $courseCode = $course 
            ?  $course->code
            : null;

        return Excel::download(
            new EnrollmentExport(
                $request->query('codperiod'),
                $request->query('codcourse'),
                $request->query('keyword'),
            ),
            'Matriculados - ' . $courseCode . ' - ' . $courseName . '.xlsx'
        );
    }

    public function records(Request $request, string $from, string $to, $keyword = null)
    {
        $query = Enrollment::with(['student.person', 'course', 'period'])
            ->whereHas('course', function ($q) {
                $q->where('status', 'A');
            })
            // ->whereHas('period', function ($q) {
            //     $q->where('is_active', true);
            // })
            ->orderByDesc('codenrollment');

        if (!empty($keyword) && $keyword !== 'null') {
            $query->whereHas(
                'student.person',
                fn($p) => $p
                    ->where('firstname',        'ILIKE', "%{$keyword}%")
                    ->orWhere('lastname_father', 'ILIKE', "%{$keyword}%")
                    ->orWhere('lastname_mom',    'ILIKE', "%{$keyword}%")
                    ->orWhere('identify_number', 'ILIKE', "%{$keyword}%")
                    ->orWhere('phone', 'ILIKE', "%{$keyword}%")
            );
        }

        if ($periodId = $request->get('codperiod')) {
            $query->where('codperiod', $periodId);
        }
        if ($courseId = $request->get('codcourse')) {
            $query->where('codcourse', $courseId);
        }

        // Agrupar por estudiante
        $all = $query->get()->groupBy('codstudent');

        $total = $all->count();

        // Paginar sobre grupos
        $paginated = $all->slice($from)->take($to - $from);

        // Transformar a un registro por estudiante con array de cursos
        $data = $paginated->map(function ($enrollments) {
            $first  = $enrollments->first();
            $person = $first->student->person;
            return [
                'codstudent'  => $first->codstudent,
                'person'      => $person,
                'carnet_url'  => $first->student->carnet_url ?? null,
                'period'      => $first->period,
                'enrollments' => $enrollments->map(fn($e) => [
                    'codenrollment' => $e->codenrollment,
                    'course'        => $e->course,
                ])->values(),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data'    => $data,
            'total'   => $total,
            'from'    => $from,
            'to'      => $to,
        ]);
    }

    public function destroy(int $codstudent)
    {
        try {
            $student     = Student::with('person')->findOrFail($codstudent);
            $enrollments = Enrollment::where('codstudent', $codstudent)->get();

            Enrollment::where('codstudent', $codstudent)->delete();

            // if ($student->carnet) {
            //     Http::post(config('app.files_url') . '/api/delete', ['path' => $student->carnet]);
            //     $student->update(['carnet' => null]);
            // }

            return response()->json([
                'success'      => true,
                'message'      => 'Inscripciones eliminadas correctamente',
                'totalRecords' => Enrollment::distinct('codstudent')->count('codstudent'),
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store(Request $request, $id = null)
    {
        $validator = Validator::make($request->all(), [
            'codstudent'   => ['required', Rule::exists('student', 'codstudent')],
            'codcourses'   => ['required', 'array', 'min:1'],
            'codcourses.*' => [Rule::exists('courses', 'codcourse')],
            'codperiod'    => ['required', Rule::exists('period', 'codperiod')],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            $student    = Student::with('person')->findOrFail($request->codstudent);
            $newCourses = $request->codcourses;

            // Inscripciones actuales del estudiante en este periodo
            $existing = Enrollment::where('codstudent', $student->codstudent)
                ->where('codperiod', $request->codperiod)
                ->get();

            $existingCourses = $existing->pluck('codcourse')->toArray();

            // ── Cursos a agregar ──────────────────────────────────────────────
            $toAdd = array_diff($newCourses, $existingCourses);
            foreach ($toAdd as $codcourse) {
                $enrollment = Enrollment::create([
                    'codstudent' => $student->codstudent,
                    'codcourse'  => $codcourse,
                    'codperiod'  => $request->codperiod,
                ]);

                // ── Auditoría: matrícula creada ───────────────────────────────
                AuditLog::record('CREATE', [
                    'entity_type' => 'Enrollment',
                    'entity_id'   => $enrollment->codenrollment,
                    'new_values'  => $enrollment->toArray(),
                    'description' => "Matrícula creada para estudiante DNI: {$student->person->identify_number} en curso: {$codcourse}, periodo: {$request->codperiod}.",
                ]);
            }

            // ── Cursos a eliminar ─────────────────────────────────────────────
            // Solo se eliminan matrículas que el usuario tuvo a la vista y pudo
            // deseleccionar (modo edición, $id presente: el formulario precargó
            // sus cursos actuales). En modo "nueva inscripción" ($id = null) el
            // formulario no conoce las matrículas previas del estudiante elegido,
            // así que nunca se debe borrar nada: solo se agregan los cursos
            // enviados, sumándose a los que ya tenía.
            $toRemove = $id ? array_diff($existingCourses, $newCourses) : [];
            if (!empty($toRemove)) {
                // Capturar datos antes de eliminar para el log
                $enrollmentsToRemove = Enrollment::where('codstudent', $student->codstudent)
                    ->where('codperiod', $request->codperiod)
                    ->whereIn('codcourse', $toRemove)
                    ->get();

                foreach ($enrollmentsToRemove as $enrollment) {
                    $oldValues = $enrollment->toArray();

                    $enrollment->delete();

                    // ── Auditoría: matrícula eliminada ────────────────────────
                    AuditLog::record('DELETE', [
                        'entity_type' => 'Enrollment',
                        'entity_id'   => $enrollment->codenrollment,
                        'old_values'  => $oldValues,
                        'description' => "Matrícula eliminada para estudiante DNI: {$student->person->identify_number} en curso: {$enrollment->codcourse}, periodo: {$request->codperiod}.",
                    ]);
                }
            }

            DB::commit();

            // Regenerar carnet con TODOS los cursos activos del estudiante,
            // sin importar a qué periodo pertenece cada matrícula: un curso
            // puede seguir dictándose aunque el sistema ya tenga otro periodo
            // marcado como activo, así que el carnet debe reflejar todas las
            // matrículas vigentes, no solo las del periodo recién enviado.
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

            Log::info("[ENROLLMENT STORE] ✅ Completado: " . count($toAdd) . " agregadas, " . count($toRemove) . " eliminadas. Estudiante: {$student->person->identify_number}");

            return response()->json([
                'success'      => true,
                'message'      => 'Inscripciones guardadas correctamente',
                'data'         => $student->fresh('person'),
                'carnet_url'   => files_url($carnet['path'], $carnet['server'] ?? null),
                'totalRecords' => Enrollment::distinct('codstudent')->count('codstudent'),
                'redirect'     => $request->redirect ?? route('enrollment.list'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('EnrollmentController@store', ['message' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Error al guardar'], 500);
        }
    }

    // ─────────────────────────────────────────────
    // INSCRIPCIÓN MASIVA POR CURSO
    // Inscribe a varios estudiantes a la vez en UN curso/periodo.
    // Es puramente aditiva (igual que store() en modo "nueva
    // inscripción"): nunca borra matrículas existentes del alumno en
    // otros cursos, solo agrega. Si el estudiante ya estaba inscrito
    // en ese curso+periodo exacto, se omite (no se duplica).
    // ─────────────────────────────────────────────
    public function storeMassive(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'codcourse'     => ['required', Rule::exists('courses', 'codcourse')],
            'codperiod'     => ['required', Rule::exists('period', 'codperiod')],
            'codstudents'   => ['required', 'array', 'min:1'],
            'codstudents.*' => [Rule::exists('student', 'codstudent')],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        ini_set('memory_limit', '1024M');
        set_time_limit(0);

        $codcourse   = $request->codcourse;
        $codperiod   = $request->codperiod;
        $codstudents = array_map('strval', $request->codstudents);

        // Estudiantes que ya están inscritos en ESTE curso+periodo → se omiten
        $alreadyEnrolled = Enrollment::where('codcourse', $codcourse)
            ->where('codperiod', $codperiod)
            ->whereIn('codstudent', $codstudents)
            ->pluck('codstudent')
            ->map(fn($v) => (string) $v)
            ->toArray();

        $toCreate = array_values(array_diff($codstudents, $alreadyEnrolled));

        $created = 0;
        $failed  = [];

        foreach ($toCreate as $codstudent) {
            try {
                $student = Student::with('person')->find($codstudent);
                if (!$student) {
                    $failed[] = ['id' => $codstudent, 'name' => null, 'reason' => 'Estudiante no encontrado'];
                    continue;
                }

                DB::beginTransaction();
                $enrollment = Enrollment::create([
                    'codstudent' => $codstudent,
                    'codcourse'  => $codcourse,
                    'codperiod'  => $codperiod,
                ]);

                AuditLog::record('CREATE', [
                    'entity_type' => 'Enrollment',
                    'entity_id'   => $enrollment->codenrollment,
                    'new_values'  => $enrollment->toArray(),
                    'description' => "Matrícula creada (masiva) para estudiante DNI: {$student->person->identify_number} en curso: {$codcourse}, periodo: {$codperiod}.",
                ]);
                DB::commit();

                $created++;

                // Regenerar carnet del estudiante (best-effort: si falla,
                // la matrícula ya quedó guardada, solo se reporta el error)
                try {
                    $enrollments = Enrollment::with(['course', 'period'])
                        ->where('codstudent', $codstudent)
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
                } catch (\Exception $e) {
                    Log::warning('[ENROLLMENT MASIVO] Falló el carné', [
                        'codstudent' => $codstudent,
                        'error'      => $e->getMessage(),
                    ]);
                    $failed[] = [
                        'id'     => $codstudent,
                        'name'   => trim(($student->person->firstname ?? '') . ' ' . ($student->person->lastname_father ?? '')),
                        'reason' => 'Inscrito, pero no se pudo generar su carné: ' . $e->getMessage(),
                    ];
                }
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('[ENROLLMENT MASIVO]', ['codstudent' => $codstudent, 'error' => $e->getMessage()]);
                $failed[] = ['id' => $codstudent, 'name' => null, 'reason' => $e->getMessage()];
            }
        }

        return response()->json([
            'success'      => true,
            'message'      => "Se inscribieron {$created} estudiante(s). " . count($alreadyEnrolled) . ' ya estaban inscritos en ese curso y periodo.',
            'created'      => $created,
            'skipped'      => count($alreadyEnrolled),
            'failed'       => $failed,
            'totalRecords' => Enrollment::distinct('codstudent')->count('codstudent'),
        ]);
    }

    public function regenerateCarnets(Request $request)
    {
        ini_set('memory_limit', '1024M');
        set_time_limit(0);

        try {
            $query = Student::with(['person']);

            if ($request->select_all) {
                if ($request->search) {
                    $keyword = $request->search;
                    $query->where(function ($q) use ($keyword) {
                        $q->where('codstudent', 'ILIKE', "%{$keyword}%")
                            ->orWhereHas('person', function ($p) use ($keyword) {
                                $p->where('firstname',        'ILIKE', "%{$keyword}%")
                                    ->orWhere('lastname_father', 'ILIKE', "%{$keyword}%")
                                    ->orWhere('lastname_mom',    'ILIKE', "%{$keyword}%");
                            });
                    });
                }
                if ($request->codcourse) {
                    $query->whereHas('enrollments', fn($q) => $q->where('codcourse', $request->codcourse));
                }
                if ($request->codperiod) {
                    $query->whereHas('enrollments', fn($q) => $q->where('codperiod', $request->codperiod));
                }
            } else {
                $ids = json_decode($request->ids, true);
                if (!$ids || !is_array($ids)) {
                    return response()->json(['success' => false, 'message' => 'IDs inválidos'], 400);
                }
                $query->whereIn('codstudent', $ids);
            }

            $students = $query->orderBy('codstudent')->get();

            if ($students->isEmpty()) {
                return response()->json(['success' => false, 'message' => 'Sin estudiantes seleccionados'], 404);
            }

            $ok     = 0;
            $failed = [];

            foreach ($students as $student) {
                try {
                    $enrollments = Enrollment::with(['course', 'period'])
                        ->where('codstudent', $student->codstudent)
                        ->whereHas('period', fn($q) => $q->where('is_active', true))
                        ->get();

                    if ($enrollments->isEmpty()) {
                        $failed[] = [
                            'id'     => $student->codstudent,
                            'name'   => optional($student->person)->firstname,
                            'reason' => 'Sin inscripciones en periodo activo',
                        ];
                        continue;
                    }

                    if ($student->carnet) {
                        $this->deleteFile($student->carnet, $student->carnet_server);
                    }

                    $carnet = $this->generateCarnetImage($student, $enrollments);

                    $student->update([
                        'carnet'        => $carnet['path'],
                        'carnet_server' => $carnet['server'],
                    ]);

                    $ok++;
                } catch (\Exception $e) {
                    Log::error('[REGENERAR CARNET]', [
                        'codstudent' => $student->codstudent,
                        'error'      => $e->getMessage(),
                    ]);
                    $failed[] = [
                        'id'     => $student->codstudent,
                        'name'   => optional($student->person)->firstname,
                        'reason' => $e->getMessage(),
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'total'   => $students->count(),
                'ok'      => $ok,
                'failed'  => $failed,
                'message' => "Se regeneraron {$ok} de {$students->count()} carnets.",
            ]);
        } catch (\Exception $e) {
            Log::error('[REGENERAR CARNETS MASIVO]', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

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
            $gender      = \App\Models\Gender::find($student->person->codgender);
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
        $box = $manager->create(120, 20)->fill('#ffffff');

        // ── 3. DATOS (caja blanca) ───────────────────
        $firstname = mb_strtoupper(data_get($student, 'person.firstname', ''), 'UTF-8');
        $lastname  = mb_strtoupper(trim(
            data_get($student, 'person.lastname_father', '') . ' ' .
                data_get($student, 'person.lastname_mom',    '')
        ), 'UTF-8');
        $phone = data_get($student, 'person.phone', '—');

        // Todos los códigos de curso separados por coma
        $courseCodes = $enrollments
            ->map(fn($e) => strtoupper((string) ($e->course->code ?? '')))
            ->filter()
            ->join(', ');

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

        // ── 4. CAJA AZUL: PERIODO + VÁLIDO HASTA ─────
        // El estudiante puede tener cursos activos en distintos periodos,
        // así que el carnet debe ser válido hasta la fecha más lejana
        // (el periodo cuyo end_date es el máximo entre todas sus matrículas activas).
        $latestPeriod = $enrollments
            ->pluck('period')
            ->filter()
            ->sortByDesc(fn($p) => $p->end_date ? \Carbon\Carbon::parse($p->end_date)->timestamp : 0)
            ->first();
        $periodName  = (string) ($latestPeriod->name ?? '—');
        $validUntil  = $latestPeriod?->end_date
            ? \Carbon\Carbon::parse($latestPeriod->end_date)->format('d/m/Y')
            : '—';

        // foreach (
        //     [
        //         ['PERIODO',      $periodName, 715, 758],
        //         ['VÁLIDO HASTA', 'INDEFINIDO', 793, 825],
        //     ] as [$label, $value, $labelY, $valueY]
        // ) {
        //     $img->text($value, 128, $valueY, function ($f) use ($fontBold, $fontRegular) {
        //         $f->filename($fontBold);
        //         $f->size(19);
        //         $f->color('#ffffff');
        //         $f->valign('middle');
        //     });
        // }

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

        // ── ADITIONAL ──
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

        $body = $this->filesHttpClient()->timeout(15)->get($url)->body();
        if (empty($body)) {
            throw new \Exception('No se pudo descargar la imagen: ' . $url);
        }

        file_put_contents($tempPath, $body);
        return $tempPath;
    }

    private function imageToBase64(string $path, string $mime): ?string
    {
        return file_exists($path)
            ? 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path))
            : null;
    }

    private function fileToBase64(string $path): ?string
    {
        return file_exists($path) ? base64_encode(file_get_contents($path)) : null;
    }
}
