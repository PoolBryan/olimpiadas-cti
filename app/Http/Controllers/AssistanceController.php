<?php

namespace App\Http\Controllers;

use App\Models\System\Student;
use App\Models\System\Assistance;
use App\Models\System\AssistanceSession;
use App\Models\System\Course;
use App\Models\System\Enrollment;
use App\Models\System\UserCourse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AssistanceController extends Controller
{
    protected int $perPage = 10;
    protected array $extend;

    public function __construct()
    {
        $this->middleware('module.permission:listar')->only('index');
        $this->middleware('module.permission:editar')->only('form');
        $this->middleware('module.permission:crear')->only('store');
        $this->middleware('module.permission:eliminar')->only('destroy');

        $this->extend = [
            'title'       => 'Asistencias',
            'title_form'  => 'Asistencia',
            'controller'  => 'assistance',
            'totalRecord' => Assistance::count(),
        ];
    }

    // ─────────────────────────────────────────────
    // HELPER — cursos del usuario autenticado
    // ─────────────────────────────────────────────

    private function getUserCourseIds(): array
    {
        return UserCourse::where('coduser', Auth::id())
            ->pluck('codcourse')
            ->toArray();
    }

    public function index()
    {
        $courseIds = $this->getUserCourseIds();

        // Solo los cursos activos asignados al profesor autenticado
        $courses = Course::whereIn('codcourse', $courseIds)
            ->where('status', 'A')
            ->orderBy('name')
            ->get();

        // Sesiones abiertas solo de sus cursos
        $openSessions = AssistanceSession::with('course')
            ->whereIn('codcourse', $courseIds)
            ->whereNull('time_ending')
            ->get();

        return view('assistance.list', [
            'extend'       => $this->extend,
            'courses'      => $courses,
            'openSessions' => $openSessions,
        ]);
    }

    public function records(Request $request, int $from, int $to, $keyword = null)
    {
        $courseIds = $this->getUserCourseIds();

        $query = Assistance::with(['student.person', 'assistance_session.course'])
            ->orderByDesc('codassistance')
            ->whereHas(
                'assistance_session',
                fn($q) =>
                $q->whereIn('codcourse', $courseIds)
            );

        if (!empty($keyword) && $keyword !== 'null') {
            $query->whereHas(
                'student.person',
                fn($p) => $p
                    ->where('firstname',        'ILIKE', "%{$keyword}%")
                    ->orWhere('lastname_father', 'ILIKE', "%{$keyword}%")
                    ->orWhere('identify_number', 'ILIKE', "%{$keyword}%")
            );
        }

        if ($courseId = $request->get('codcourse')) {
            // Verificar que el curso pertenece al usuario
            if (in_array($courseId, $courseIds)) {
                $query->whereHas(
                    'assistance_session',
                    fn($q) =>
                    $q->where('codcourse', $courseId)
                );
            }
        }

        if ($date = $request->get('date')) {
            $query->whereHas(
                'assistance_session',
                fn($q) =>
                $q->whereDate('date', $date)
            );
        }

        $total = (clone $query)->count();
        $data  = $query->skip($from)->take($to - $from)->get();

        return response()->json([
            'success' => true,
            'data'    => $data,
            'total'   => $total,
            'from'    => $from,
            'to'      => $to,
        ]);
    }

    // ─────────────────────────────────────────────
    // DESTROY
    // ─────────────────────────────────────────────

    public function destroy($id)
    {
        try {
            $assistance = Assistance::whereHas(
                'assistance_session',
                fn($q) =>
                $q->whereIn('codcourse', $this->getUserCourseIds())
            )->findOrFail($id);

            $assistance->delete();

            return response()->json([
                'success'      => true,
                'message'      => 'Registro eliminado correctamente',
                'totalRecords' => 0,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    // ─────────────────────────────────────────────
    // APERTURAR SESIÓN
    // ─────────────────────────────────────────────

    public function opening(Request $request)
    {
        $request->validate([
            'codcourse' => 'required|exists:courses,codcourse',
        ]);

        // Verificar que el curso está asignado al usuario
        $courseIds = $this->getUserCourseIds();
        if (!in_array($request->codcourse, $courseIds)) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para gestionar este curso',
            ], 403);
        }

        // Verificar si ya existe una sesión (abierta o cerrada) para ESTE curso HOY
        $alreadyExistsToday = AssistanceSession::where('codcourse', $request->codcourse)
            ->whereDate('date', Carbon::today())
            ->exists();

        if ($alreadyExistsToday) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe una sesión para hoy',
            ], 422);
        }

        $session = AssistanceSession::create([
            'codcourse'    => $request->codcourse,
            'date'         => Carbon::today(),
            'time_opening' => Carbon::now(),
            'time_ending'  => null,
            'mode'         => AssistanceSession::MODE_ENTRY,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Sesión aperturada correctamente',
            'data'    => $session->load('course'),
        ]);
    }


    public function startExit(Request $request)
    {
        $request->validate([
            'codcourse' => 'required|exists:courses,codcourse',
        ]);

        $courseIds = $this->getUserCourseIds();

        if (!in_array($request->codcourse, $courseIds)) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para gestionar este curso',
            ], 403);
        }

        $session = AssistanceSession::where('codcourse', $request->codcourse)
            ->whereNull('time_ending')
            ->first();

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'No hay sesión activa',
            ], 422);
        }

        $session->update([
            'mode' => AssistanceSession::MODE_EXIT,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Modo salida iniciado correctamente',
        ]);
    }

    // ─────────────────────────────────────────────
    // CERRAR SESIÓN
    // ─────────────────────────────────────────────

    public function closing(Request $request)
    {
        $request->validate([
            'codcourse' => 'required|exists:courses,codcourse',
        ]);

        // Verificar que el curso está asignado al usuario
        $courseIds = $this->getUserCourseIds();
        if (!in_array($request->codcourse, $courseIds)) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para gestionar este curso',
            ], 403);
        }

        $session = AssistanceSession::where('codcourse', $request->codcourse)
            ->whereNull('time_ending')
            ->first();

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'No hay sesión abierta para este curso',
            ], 422);
        }

        // Obtener estudiantes matriculados en el curso
        // (sin filtrar por periodo activo: el curso puede seguir dictándose
        // aunque el sistema ya tenga otro periodo marcado como activo;
        // lo único que importa es la matrícula vigente en ESTE curso,
        // igual que en validateAttendance()/validateAttendanceExternal())
        $enrolledStudents = Enrollment::where('codcourse', $session->codcourse)
            ->where('status', 'A')
            ->pluck('codstudent');

        // Obtener los que ya tienen asistencia en esta sesión
        $presentStudents = Assistance::where('codassistance_session', $session->codassistance_session)
            ->pluck('codstudent');

        // Los ausentes = matriculados que no tienen registro
        $absentStudents = $enrolledStudents->diff($presentStudents);

        // Insertar ausentes en bloque
        $now = Carbon::now();
        $absences = $absentStudents->map(fn($codstudent) => [
            'codassistance_session' => $session->codassistance_session,
            'codstudent'            => $codstudent,
            'time_entry'            => null,
            'status'                => 'absent',
            'observation'           => null,
            'created_at'            => $now,
            'updated_at'            => $now,
        ])->values()->all();

        Assistance::insert($absences);

        // Luego cierras la sesión
        $session->update([
            'mode'        => AssistanceSession::MODE_CLOSED,
            'time_ending' => Carbon::now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Sesión cerrada correctamente',
        ]);
    }

    // ─────────────────────────────────────────────
    // TOMAR ASISTENCIA (vista)
    // ─────────────────────────────────────────────

    public function take()
    {
        $this->extend['controller'] = 'assistance_take';
        return view('assistance.take', ['extend' => $this->extend]);
    }

    // ─────────────────────────────────────────────
    // ASISTENCIA MANUAL (solo superadmin codprofile=1)
    // ─────────────────────────────────────────────

    public function manualForm()
    {
        if (Auth::user()->codprofile !== 1) {
            abort(403, 'Acceso no autorizado.');
        }

        $courses = Course::where('status', 'A')->orderBy('name')->get();

        return view('assistance.manual', [
            'extend' => array_merge($this->extend, [
                'title'      => 'Asistencia Manual',
                'controller' => 'assistance_manual',
                'view'       => 'list',
            ]),
        ]);
    }

    public function manualAvailableCourses(Request $request)
    {
        if (Auth::user()->codprofile !== 1) {
            return response()->json(['success' => false, 'message' => 'Acceso no autorizado.'], 403);
        }

        $request->validate(['date' => 'required|date']);

        // IDs de cursos que YA tienen sesión en esa fecha
        $takenIds = AssistanceSession::whereDate('date', $request->date)
            ->pluck('codcourse')
            ->toArray();

        $courses = Course::where('status', 'A')
            ->whereNotIn('codcourse', $takenIds)
            ->orderBy('name')
            ->get(['codcourse', 'code', 'name']);

        return response()->json(['success' => true, 'data' => $courses]);
    }

    public function manualStudents(Request $request)
    {
        if (Auth::user()->codprofile !== 1) {
            return response()->json(['success' => false, 'message' => 'Acceso no autorizado.'], 403);
        }

        $request->validate(['codcourse' => 'required|exists:courses,codcourse']);

        $enrollments = Enrollment::with('student.person')
            ->where('codcourse', $request->codcourse)
            ->where('status', 'A')
            ->get()
            ->filter(fn($e) => $e->student?->person)
            ->sortBy(fn($e) => ($e->student->person->lastname_father ?? '') . ($e->student->person->lastname_mom ?? ''));

        $data = $enrollments->values()->map(fn($e) => [
            'codstudent' => $e->student->codstudent,
            'dni'        => $e->student->person->identify_number ?? '',
            'name'       => trim(
                ($e->student->person->lastname_father ?? '') . ' ' .
                ($e->student->person->lastname_mom    ?? '') . ' ' .
                ($e->student->person->firstname       ?? '')
            ),
        ]);

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function storeManual(Request $request)
    {
        if (Auth::user()->codprofile !== 1) {
            return response()->json(['success' => false, 'message' => 'Acceso no autorizado.'], 403);
        }

        $request->validate([
            'codcourse'   => 'required|exists:courses,codcourse',
            'date'        => 'required|date',
            'time_entry'  => 'required|date_format:H:i',
            'attendance'  => 'required|array',
            'attendance.*' => 'required|in:present,absent',
        ]);

        $alreadyExists = AssistanceSession::where('codcourse', $request->codcourse)
            ->whereDate('date', $request->date)
            ->exists();

        if ($alreadyExists) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe una sesión de asistencia para ese curso en esa fecha.',
            ], 422);
        }

        $entryTime = Carbon::parse($request->date . ' ' . $request->time_entry);
        $exitTime  = $entryTime->copy()->addHours(2);

        $session = AssistanceSession::create([
            'codcourse'    => $request->codcourse,
            'date'         => $request->date,
            'time_opening' => $entryTime,
            'time_ending'  => $exitTime,
            'mode'         => AssistanceSession::MODE_CLOSED,
        ]);

        $now     = Carbon::now();
        $records = [];

        foreach ($request->attendance as $codstudent => $status) {
            $records[] = [
                'codassistance_session' => $session->codassistance_session,
                'codstudent'            => (int) $codstudent,
                'time_entry'            => $status === 'present' ? $entryTime : null,
                'time_exit'             => $status === 'present' ? $exitTime  : null,
                'status'                => $status,
                'status_exit'           => $status === 'present' ? 'present' : null,
                'observation'           => null,
                'created_at'            => $now,
                'updated_at'            => $now,
            ];
        }

        Assistance::insert($records);

        return response()->json([
            'success' => true,
            'message' => 'Sesión de asistencia creada correctamente.',
        ]);
    }

    // ─────────────────────────────────────────────
    // VALIDAR ASISTENCIA (API / escáner QR)
    // ─────────────────────────────────────────────

    public function validateAttendance(Request $request)
    {
        $dni       = trim($request->dni ?? '');
        $isLate    = $request->late === 'late';
        $codcourse = $request->codcourse ?? null;

        if (!$dni) {
            return response()->json(['success' => false, 'message' => 'DNI no enviado']);
        }

        if ($codcourse) {
            $courseIds = $this->getUserCourseIds();
            if (!in_array($codcourse, $courseIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No tienes permiso para este curso',
                ], 403);
            }
        }

        $student = Student::whereHas(
            'person',
            fn($q) =>
            $q->where('identify_number', $dni)
        )->first();

        if (!$student) {
            return response()->json(['success' => false, 'message' => 'Estudiante no encontrado']);
        }

        $sessionQuery = AssistanceSession::whereNull('time_ending')
            ->whereDate('date', Carbon::today());

        if ($codcourse) {
            $sessionQuery->where('codcourse', $codcourse);
        } else {
            $sessionQuery->whereIn('codcourse', $this->getUserCourseIds());
        }

        $session = $sessionQuery->first();

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'No hay sesión activa' . ($codcourse ? ' para este curso' : ''),
            ]);
        }

        if ($session->mode === AssistanceSession::MODE_CLOSED) {
            return response()->json([
                'success' => false,
                'message' => 'La sesión ya fue cerrada',
            ]);
        }

        // ── VALIDAR MATRÍCULA ──────────────────────────────
        $enrolled = Enrollment::where('codstudent', $student->codstudent)
            ->where('codcourse', $session->codcourse)
            ->where('status', 'A')
            ->exists();

        if (!$enrolled) {
            return response()->json([
                'success' => false,
                'message' => 'El estudiante no está matriculado en este curso',
            ]);
        }
        // ──────────────────────────────────────────────────

        $attendance = Assistance::where(
            'codassistance_session',
            $session->codassistance_session
        )
            ->where('codstudent', $student->codstudent)
            ->first();

        /**
         * MODO ENTRADA
         */
        if ($session->mode === AssistanceSession::MODE_ENTRY) {

            if ($attendance) {
                return response()->json([
                    'success' => true,
                    'message' => 'Asistencia ya registrada',
                ]);
            }

            $status = $isLate ? 'late' : 'present';

            $attendance = Assistance::create([
                'codassistance_session' => $session->codassistance_session,
                'codstudent'            => $student->codstudent,
                'time_entry'            => Carbon::now(),
                'status'                => $status,
                'observation'           => $isLate
                    ? ($request->observation ?: 'Tardanza')
                    : null,
            ]);

            return response()->json([
                'success' => true,
                'message' => $isLate
                    ? 'Tardanza registrada'
                    : 'Asistencia registrada',
            ]);
        }

        /**
         * MODO SALIDA
         */
        if ($session->mode === AssistanceSession::MODE_EXIT) {

            if (!$attendance) {
                return response()->json([
                    'success' => false,
                    'message' => 'El estudiante no registró entrada',
                ]);
            }

            if ($attendance->time_exit) {
                return response()->json([
                    'success' => true,
                    'message' => 'Salida ya registrada',
                ]);
            }

            $attendance->update([
                'time_exit'   => Carbon::now(),
                'status_exit' => 'present',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Salida registrada correctamente',
            ]);
        }
    }

    public function validateAttendanceExternal($dni, $late = null)
    {
        $isLate = $late === 'late';

        $student = Student::whereHas(
            'person',
            fn($q) =>
            $q->where('identify_number', $dni)
        )->first();

        if (!$student) {
            return view('assistance.validate', [
                'extend'  => $this->extend,
                'success' => false,
                'message' => 'Estudiante no encontrado',
                'data'    => null,
            ]);
        }

        $session = AssistanceSession::whereNull('time_ending')
            ->whereDate('date', Carbon::today())
            ->whereHas('course.enrollments', function ($q) use ($student) {
                $q->where('codstudent', $student->codstudent)
                    ->where('status', 'A');
            })
            ->first();

        if (!$session) {
            return view('assistance.validate', [
                'extend'  => $this->extend,
                'success' => false,
                'message' => 'No hay sesión activa hoy',
                'data'    => null,
            ]);
        }

        // ── VALIDAR MATRÍCULA ──────────────────────────────
        $enrolled = Enrollment::where('codstudent', $student->codstudent)
            ->where('codcourse', $session->codcourse)
            ->where('status', 'A')
            ->exists();

        if (!$enrolled) {
            return view('assistance.validate', [
                'extend'  => $this->extend,
                'success' => false,
                'message' => 'El estudiante no está matriculado en este curso',
                'data'    => null,
            ]);
        }
        // ──────────────────────────────────────────────────

        $exists = Assistance::where('codassistance_session', $session->codassistance_session)
            ->where('codstudent', $student->codstudent)
            ->exists();

        if ($exists) {
            return view('assistance.validate', [
                'extend'  => $this->extend,
                'success' => true,
                'message' => 'Asistencia ya registrada',
                'data'    => null,
            ]);
        }

        $status     = $isLate ? 'late' : 'present';
        $attendance = Assistance::create([
            'codassistance_session' => $session->codassistance_session,
            'codstudent'            => $student->codstudent,
            'time_entry'            => Carbon::now(),
            'status'                => $status,
            'observation'           => $isLate ? 'Registro tardío' : null,
        ]);

        return view('assistance.validate', [
            'extend'  => $this->extend,
            'success' => true,
            'message' => $isLate ? 'Tardanza registrada' : 'Asistencia registrada correctamente',
            'data'    => $attendance,
        ]);
    }

    public function justify(Request $request, int $id)
    {
        $request->validate([
            'observation' => 'required|string|max:255',
        ]);

        try {
            $assistance = Assistance::whereHas(
                'assistance_session',
                fn($q) => $q->whereIn('codcourse', $this->getUserCourseIds())
            )
                ->where('status', 'absent')
                ->findOrFail($id);

            $assistance->update([
                'status'      => 'justify',
                'observation' => $request->observation,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Asistencia justificada correctamente',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function markPresent(int $id)
    {
        try {
            $assistance = Assistance::with('assistance_session')
                ->whereHas(
                    'assistance_session',
                    fn($q) => $q->whereIn('codcourse', $this->getUserCourseIds())
                                ->where('mode', AssistanceSession::MODE_CLOSED)
                )
                ->where('status', 'absent')
                ->findOrFail($id);

            $timeOpening = $assistance->assistance_session->time_opening;

            $assistance->update([
                'status'     => 'present',
                'time_entry' => $timeOpening,
                'time_exit'  => $timeOpening,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Asistencia marcada como presente',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
