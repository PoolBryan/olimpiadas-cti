<?php

namespace App\Http\Controllers;

use App\Models\System\Course;
use App\Models\System\CourseModule;
use App\Models\System\Enrollment;
use App\Models\System\Student;
use App\Models\System\StudentNote;
use App\Models\System\UserCourse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NoteController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    // Vista principal para ingresar notas
    public function take(Request $request)
    {
        $assignedIds = UserCourse::where('coduser', Auth::id())->pluck('codcourse');
        $courses     = Course::whereIn('codcourse', $assignedIds)->where('status', 'A')->orderBy('name')->get();
        $courseId  = $request->get('codcourse');
        $course    = $courseId ? Course::find($courseId) : null;
        $modules   = collect();
        $rows      = collect();

        if ($course) {
            $modules = CourseModule::where('codcourse', $courseId)
                ->where('status', 'A')
                ->orderBy('order')
                ->get();

            $moduleIds = $modules->pluck('codcourse_module');

            $enrollments = Enrollment::with('student.person')
                ->where('codcourse', $courseId)
                ->where('status', 'A')
                ->get()
                ->filter(fn($e) => $e->student?->person)
                ->sortBy(fn($e) =>
                    ($e->student?->person->lastname_father ?? '') .
                    ($e->student?->person->lastname_mom    ?? '')
                );

            $notes = StudentNote::whereIn('codenrollment', $enrollments->pluck('codenrollment'))
                ->whereIn('codcourse_module', $moduleIds)
                ->get()
                ->groupBy('codenrollment');

            foreach ($enrollments->values() as $i => $enrollment) {
                $person = $enrollment->student->person;
                $enrollNotes  = $notes->get($enrollment->codenrollment, collect())
                    ->keyBy('codcourse_module');

                $scoreData = [];
                foreach ($modules as $mod) {
                    $note = $enrollNotes->get($mod->codcourse_module);
                    $scoreData[$mod->codcourse_module] = [
                        'codnote' => $note?->codnote,
                        'score'   => $note?->score,
                    ];
                }

                $rows->push([
                    'n'             => $i + 1,
                    'codenrollment' => $enrollment->codenrollment,
                    'dni'           => $person->identify_number ?? '',
                    'name'          => trim(
                        ($person->lastname_father ?? '') . ' ' .
                        ($person->lastname_mom    ?? '') . ' ' .
                        ($person->firstname       ?? '')
                    ),
                    'scores'        => $scoreData,
                ]);
            }
        }

        return view('note.take', [
            'extend'  => [
                'title'      => 'Registro de Notas',
                'controller' => 'note_take',
                'view'       => 'list',
            ],
            'courses'  => $courses,
            'course'   => $course,
            'modules'  => $modules,
            'rows'     => $rows,
        ]);
    }

    // Guardar todas las notas de un curso en batch
    public function store(Request $request)
    {
        $request->validate([
            'codcourse' => 'required|integer',
            'notes'     => 'required|array',
            'notes.*.codcourse_module' => 'required|integer',
            'notes.*.codenrollment'    => 'required|integer',
            'notes.*.score'            => 'nullable|numeric|min:0|max:20',
        ]);

        // Solo el docente asignado al curso puede registrar sus notas, y solo
        // sobre módulos y matrículas de ESE curso.
        $codcourse = (int) $request->codcourse;
        $assigned  = UserCourse::where('coduser', Auth::id())->where('codcourse', $codcourse)->exists();
        if (!$assigned) {
            return response()->json(['success' => false, 'message' => 'No tienes asignado este curso.'], 403);
        }

        $validModules     = CourseModule::where('codcourse', $codcourse)->pluck('codcourse_module')->map(fn($v) => (int) $v)->all();
        $validEnrollments = Enrollment::where('codcourse', $codcourse)->pluck('codenrollment')->map(fn($v) => (int) $v)->all();
        foreach ($request->notes as $item) {
            if (!in_array((int) $item['codcourse_module'], $validModules, true) || !in_array((int) $item['codenrollment'], $validEnrollments, true)) {
                return response()->json(['success' => false, 'message' => 'Hay notas que no pertenecen a este curso.'], 422);
            }
        }

        try {
            foreach ($request->notes as $item) {
                StudentNote::updateOrCreate(
                    [
                        'codcourse_module' => $item['codcourse_module'],
                        'codenrollment'    => $item['codenrollment'],
                    ],
                    ['score' => $item['score'] !== '' && $item['score'] !== null ? $item['score'] : null]
                );
            }

            return response()->json(['success' => true, 'message' => 'Notas guardadas correctamente']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }
}
