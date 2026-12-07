<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\System\Assistance;
use App\Models\System\Course;
use App\Models\System\Enrollment;
use App\Models\System\Justification;
use App\Models\System\Student;
use App\Models\System\UserCourse;
use Illuminate\Http\Request;

class ParentAssistanceController extends Controller
{
    private const STATUS_LABELS = [
        'present' => 'Presente',
        'absent'  => 'Ausente',
        'late'    => 'Tardanza',
        'justify' => 'Justificado',
    ];

    /* =============================================
       HELPER PRIVADO — Buscar estudiante por DNI
    ============================================= */
    private function findStudentByDni(string $dni): ?Student
    {
        return Student::with('person')
            ->whereHas('person', fn($p) => $p->where('identify_number', $dni))
            ->first();
    }

    /* =============================================
       HELPER PRIVADO — Verificar matrícula activa
       del estudiante en un curso activo
    ============================================= */
    private function isEnrolled(Student $student, int $codcourse): bool
    {
        return Enrollment::where('codstudent', $student->codstudent)
            ->where('codcourse', $codcourse)
            ->where('status', 'A')
            ->whereHas('course', fn($q) => $q->where('status', 'A'))
            ->exists();
    }

    /* =============================================
       HELPER PRIVADO — Normalizar teléfono peruano
       a formato E.164 sin el "+" (51XXXXXXXXX)
    ============================================= */
    private function normalizePhone(?string $rawPhone): ?string
    {
        if (empty($rawPhone)) {
            return null;
        }

        $phone = preg_replace('/\D/', '', $rawPhone);
        $phone = preg_replace('/^(51|0051)/', '', $phone);

        if (strlen($phone) !== 9) {
            return null;
        }

        return '51' . $phone;
    }

    /* =============================================
       GET /api/public/parent/student/{dni}
       Dado el DNI del estudiante, devuelve su nombre
       y los cursos activos en los que está matriculado
       (para que el padre elija en cuál ver la asistencia).
    ============================================= */

    /**
     * @OA\Get(
     *     path="/public/parent/student/{dni}",
     *     operationId="parentStudent",
     *     tags={"Padres — Asistencia"},
     *     summary="Buscar estudiante por DNI",
     *     description="Dado el DNI del estudiante (hijo/a), devuelve su nombre completo y los cursos activos en los que está matriculado.",
     *     security={{"ApiKeyAuth":{}}},
     *
     *     @OA\Parameter(
     *         name="dni",
     *         in="path",
     *         required=true,
     *         description="DNI del estudiante",
     *         @OA\Schema(type="string", example="72839145")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Estudiante encontrado",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="dni", type="string", example="72839145"),
     *                 @OA\Property(property="fullname", type="string", example="Juan Pérez López"),
     *                 @OA\Property(
     *                     property="courses",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="codcourse", type="integer", example=1),
     *                         @OA\Property(property="code", type="string", example="12E"),
     *                         @OA\Property(property="name", type="string", example="Matemática")
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="No se encontró un estudiante con ese DNI, o no tiene cursos activos"),
     *     @OA\Response(response=422, description="El DNI es requerido"),
     *     @OA\Response(response=401, description="API Key inválida o ausente")
     * )
     */
    public function student(Request $request, ?string $dni = null)
    {
        $dni = trim($dni ?? $request->query('dni', ''));

        if (empty($dni)) {
            return response()->json([
                'success' => false,
                'message' => 'El DNI es requerido.',
            ], 422);
        }

        $student = $this->findStudentByDni($dni);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró un estudiante con este DNI.',
            ], 404);
        }

        $courses = Enrollment::with('course')
            ->where('codstudent', $student->codstudent)
            ->where('status', 'A')
            ->whereHas('course', fn($q) => $q->where('status', 'A'))
            ->get()
            ->pluck('course')
            ->filter()
            ->unique('codcourse')
            ->values()
            ->map(fn($course) => [
                'codcourse' => $course->codcourse,
                'code'      => $course->code,
                'name'      => $course->name,
            ]);

        if ($courses->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'El estudiante no tiene cursos activos.',
            ], 404);
        }

        $person   = $student->person;
        $fullname = trim(
            ($person?->firstname ?? '') . ' ' .
                ($person?->lastname_father ?? '') . ' ' .
                ($person?->lastname_mom ?? '')
        );

        return response()->json([
            'success' => true,
            'data'    => [
                'dni'      => $person?->identify_number ?? $dni,
                'fullname' => $fullname,
                'courses'  => $courses,
            ],
        ]);
    }

    /* =============================================
       GET /api/public/parent/assistance/{dni}/{codcourse}
       Devuelve el registro de la ÚLTIMA sesión de asistencia
       tomada en ese curso para ese estudiante (no todos los
       días hay sesión: solo cuando el docente la abre y la toma).
    ============================================= */

    /**
     * @OA\Get(
     *     path="/public/parent/assistance/{dni}/{codcourse}",
     *     operationId="parentAssistance",
     *     tags={"Padres — Asistencia"},
     *     summary="Última asistencia del estudiante en un curso",
     *     description="Dado el DNI del estudiante y el código de un curso en el que está matriculado, devuelve el registro de la última sesión de asistencia tomada en ese curso (entrada, salida, estado y observaciones).",
     *     security={{"ApiKeyAuth":{}}},
     *
     *     @OA\Parameter(
     *         name="dni",
     *         in="path",
     *         required=true,
     *         description="DNI del estudiante",
     *         @OA\Schema(type="string", example="72839145")
     *     ),
     *     @OA\Parameter(
     *         name="codcourse",
     *         in="path",
     *         required=true,
     *         description="Código (ID) del curso en el que está matriculado el estudiante",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Operación exitosa. Revisar 'has_record' para saber si ya existe una sesión tomada.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="dni", type="string", example="72839145"),
     *                 @OA\Property(property="fullname", type="string", example="Juan Pérez López"),
     *                 @OA\Property(
     *                     property="course",
     *                     type="object",
     *                     @OA\Property(property="codcourse", type="integer", example=1),
     *                     @OA\Property(property="code", type="string", example="12E"),
     *                     @OA\Property(property="name", type="string", example="Matemática")
     *                 ),
     *                 @OA\Property(property="has_record", type="boolean", example=true),
     *                 @OA\Property(property="date", type="string", example="2026-08-14"),
     *                 @OA\Property(property="time_entry", type="string", nullable=true, example="07:58:00"),
     *                 @OA\Property(property="time_exit", type="string", nullable=true, example="13:05:00"),
     *                 @OA\Property(property="status", type="string", example="present"),
     *                 @OA\Property(property="status_label", type="string", example="Presente"),
     *                 @OA\Property(property="status_exit", type="string", nullable=true, example="present"),
     *                 @OA\Property(property="observation", type="string", nullable=true),
     *                 @OA\Property(property="observation_exit", type="string", nullable=true)
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="No se encontró el estudiante, o no está matriculado en ese curso"),
     *     @OA\Response(response=422, description="Faltan parámetros requeridos"),
     *     @OA\Response(response=401, description="API Key inválida o ausente")
     * )
     */
    public function assistance(Request $request, ?string $dni = null, ?int $codcourse = null)
    {
        $dni = trim($dni ?? $request->query('dni', ''));

        if (empty($dni) || empty($codcourse)) {
            return response()->json([
                'success' => false,
                'message' => 'El DNI y el curso son requeridos.',
            ], 422);
        }

        $student = $this->findStudentByDni($dni);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró un estudiante con este DNI.',
            ], 404);
        }

        $course = Course::where('status', 'A')->find($codcourse);

        $enrolled = Enrollment::where('codstudent', $student->codstudent)
            ->where('codcourse', $codcourse)
            ->where('status', 'A')
            ->exists();

        if (!$course || !$enrolled) {
            return response()->json([
                'success' => false,
                'message' => 'El estudiante no está matriculado en este curso.',
            ], 404);
        }

        $person   = $student->person;
        $fullname = trim(
            ($person?->firstname ?? '') . ' ' .
                ($person?->lastname_father ?? '') . ' ' .
                ($person?->lastname_mom ?? '')
        );

        // Última asistencia registrada de este estudiante en este curso
        // (no todos los días hay sesión: solo cuando el docente la abre y la toma).
        $assistance = Assistance::with('assistance_session')
            ->where('codstudent', $student->codstudent)
            ->whereHas('assistance_session', fn($q) => $q->where('codcourse', $codcourse))
            ->join('system.assistance_session', 'system.assistance_session.codassistance_session', '=', 'system.assistance.codassistance_session')
            ->orderByDesc('system.assistance_session.date')
            ->orderByDesc('system.assistance_session.time_opening')
            ->select('system.assistance.*')
            ->first();

        $courseData = [
            'codcourse' => $course->codcourse,
            'code'      => $course->code,
            'name'      => $course->name,
        ];

        if (!$assistance) {
            return response()->json([
                'success' => true,
                'data'    => [
                    'dni'        => $person?->identify_number ?? $dni,
                    'fullname'   => $fullname,
                    'course'     => $courseData,
                    'has_record' => false,
                    'message'    => 'Aún no se ha tomado asistencia en este curso.',
                ],
            ]);
        }

        $session = $assistance->assistance_session;

        return response()->json([
            'success' => true,
            'data'    => [
                'dni'              => $person?->identify_number ?? $dni,
                'fullname'         => $fullname,
                'course'           => $courseData,
                'has_record'       => true,
                'date'             => $session?->date,
                'time_entry'       => $assistance->time_entry,
                'time_exit'        => $assistance->time_exit,
                'status'           => $assistance->status,
                'status_label'     => self::STATUS_LABELS[$assistance->status] ?? $assistance->status,
                'status_exit'      => $assistance->status_exit,
                'observation'      => $assistance->observation,
                'observation_exit' => $assistance->observation_exit,
            ],
        ]);
    }

    /* =============================================
       GET /api/parent/history/{dni}/{codcourse}
       Historial paginado de sesiones de asistencia
       tomadas en un curso para un estudiante.
    ============================================= */
    public function history(Request $request, ?string $dni = null, ?int $codcourse = null)
    {
        $dni = trim($dni ?? $request->query('dni', ''));

        if (empty($dni) || empty($codcourse)) {
            return response()->json([
                'success' => false,
                'message' => 'El DNI y el curso son requeridos.',
            ], 422);
        }

        $student = $this->findStudentByDni($dni);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró un estudiante con este DNI.',
            ], 404);
        }

        $course = Course::where('status', 'A')->find($codcourse);

        if (!$course || !$this->isEnrolled($student, $codcourse)) {
            return response()->json([
                'success' => false,
                'message' => 'El estudiante no está matriculado en este curso.',
            ], 404);
        }

        $perPage = (int) $request->query('per_page', 15);
        $perPage = $perPage > 0 && $perPage <= 50 ? $perPage : 15;

        $records = Assistance::with('assistance_session')
            ->where('codstudent', $student->codstudent)
            ->whereHas('assistance_session', fn($q) => $q->where('codcourse', $codcourse))
            ->join('system.assistance_session', 'system.assistance_session.codassistance_session', '=', 'system.assistance.codassistance_session')
            ->orderByDesc('system.assistance_session.date')
            ->orderByDesc('system.assistance_session.time_opening')
            ->select('system.assistance.*')
            ->paginate($perPage);

        $items = $records->getCollection()->map(function (Assistance $assistance) {
            $session = $assistance->assistance_session;

            return [
                'date'             => $session?->date,
                'time_entry'       => $assistance->time_entry,
                'time_exit'        => $assistance->time_exit,
                'status'           => $assistance->status,
                'status_label'     => self::STATUS_LABELS[$assistance->status] ?? $assistance->status,
                'status_exit'      => $assistance->status_exit,
                'observation'      => $assistance->observation,
                'observation_exit' => $assistance->observation_exit,
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => [
                'course' => [
                    'codcourse' => $course->codcourse,
                    'code'      => $course->code,
                    'name'      => $course->name,
                ],
                'items'        => $items,
                'current_page' => $records->currentPage(),
                'last_page'    => $records->lastPage(),
                'total'        => $records->total(),
            ],
        ]);
    }

    /* =============================================
       GET /api/parent/teacher/{codcourse}
       Docente(s) asignados a un curso, con su
       teléfono normalizado para WhatsApp.
    ============================================= */
    public function teacher(Request $request, ?int $codcourse = null)
    {
        if (empty($codcourse)) {
            return response()->json([
                'success' => false,
                'message' => 'El curso es requerido.',
            ], 422);
        }

        $course = Course::where('status', 'A')->find($codcourse);

        if (!$course) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró el curso.',
            ], 404);
        }

        $teachers = UserCourse::with('user.person', 'user.profile')
            ->where('codcourse', $codcourse)
            ->get()
            ->filter(fn($uc) => $uc->user && strcasecmp((string) $uc->user->profile?->name_short, 'professor') === 0)
            ->map(function ($uc) {
                $person = $uc->user->person;
                $name   = trim(
                    ($person?->firstname ?? '') . ' ' .
                        ($person?->lastname_father ?? '') . ' ' .
                        ($person?->lastname_mom ?? '')
                );

                return [
                    'fullname' => $name,
                    'phone'    => $this->normalizePhone($person?->phone),
                ];
            })
            ->filter(fn($t) => !empty($t['phone']))
            ->values();

        return response()->json([
            'success' => true,
            'data'    => [
                'course'   => [
                    'codcourse' => $course->codcourse,
                    'code'      => $course->code,
                    'name'      => $course->name,
                ],
                'teachers' => $teachers,
            ],
        ]);
    }

    /* =============================================
       POST /api/parent/justify
       Registra una justificación del padre y
       devuelve los enlaces de WhatsApp a los
       docentes del curso con el mensaje sugerido.
    ============================================= */
    public function justify(Request $request)
    {
        $data = $request->validate([
            'dni'       => 'required|string',
            'codcourse' => 'required|integer',
            'reason'    => 'required|string|max:500',
        ]);

        $student = $this->findStudentByDni($data['dni']);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró un estudiante con este DNI.',
            ], 404);
        }

        $course = Course::where('status', 'A')->find($data['codcourse']);

        if (!$course || !$this->isEnrolled($student, $data['codcourse'])) {
            return response()->json([
                'success' => false,
                'message' => 'El estudiante no está matriculado en este curso.',
            ], 404);
        }

        $person   = $student->person;
        $fullname = trim(
            ($person?->firstname ?? '') . ' ' .
                ($person?->lastname_father ?? '') . ' ' .
                ($person?->lastname_mom ?? '')
        );

        Justification::create([
            'codstudent' => $student->codstudent,
            'codcourse'  => $course->codcourse,
            'dni'        => $data['dni'],
            'reason'     => $data['reason'],
        ]);

        $message = "Hola, soy el/la apoderado(a) de *{$fullname}* ({$data['dni']}), del curso *{$course->name}*.\n\n" .
            "Motivo de la justificación:\n{$data['reason']}";

        $teachers = UserCourse::with('user.person', 'user.profile')
            ->where('codcourse', $course->codcourse)
            ->get()
            ->filter(fn($uc) => $uc->user && strcasecmp((string) $uc->user->profile?->name_short, 'professor') === 0)
            ->map(function ($uc) use ($message) {
                $person = $uc->user->person;
                $name   = trim(
                    ($person?->firstname ?? '') . ' ' .
                        ($person?->lastname_father ?? '') . ' ' .
                        ($person?->lastname_mom ?? '')
                );
                $phone = $this->normalizePhone($person?->phone);

                return [
                    'fullname'   => $name,
                    'phone'      => $phone,
                    'whatsapp_url' => $phone ? 'https://wa.me/' . $phone . '?text=' . rawurlencode($message) : null,
                ];
            })
            ->filter(fn($t) => !empty($t['phone']))
            ->values();

        return response()->json([
            'success' => true,
            'data'    => [
                'message'  => 'Justificación registrada correctamente.',
                'teachers' => $teachers,
            ],
        ]);
    }
}
