<?php

namespace App\Http\Controllers;

use App\Models\System\Course;
use App\Models\System\CourseModule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CourseModuleController extends Controller
{
    protected array $extend;

    public function __construct()
    {
        $this->extend = [
            'title'       => 'Módulos de Curso',
            'title_form'  => 'módulo',
            'controller'  => 'course_module',
            'view'        => 'list',
            'totalRecord' => CourseModule::count(),
        ];
    }

    public function index()
    {
        $courses = Course::where('status', 'A')
            ->with(['courseModules'])
            ->orderBy('name')
            ->get();

        return view('course_module.list', [
            'extend'  => $this->extend,
            'courses' => $courses,
        ]);
    }

    // $codcourse = course ID (null = new, id = edit mode for that course)
    public function form($codcourse = null)
    {
        $this->extend['view'] = 'form';

        $course  = $codcourse ? Course::findOrFail($codcourse) : null;
        $modules = $codcourse
            ? CourseModule::where('codcourse', $codcourse)->orderBy('order')->get()
            : collect();

        return view('course_module.form', [
            'extend'  => $this->extend,
            'courses' => Course::where('status', 'A')->orderBy('name')->get(),
            'course'  => $course,
            'modules' => $modules,
        ]);
    }

    // API: devuelve los módulos de un curso (para carga dinámica via AJAX)
    public function getModules(int $codcourse)
    {
        $modules = CourseModule::where('codcourse', $codcourse)
            ->orderBy('order')
            ->get(['codcourse_module', 'name', 'order', 'status']);

        return response()->json(['success' => true, 'data' => $modules]);
    }

    // Guarda TODOS los módulos de un curso de una sola vez
    public function store(Request $request, int $codcourse)
    {
        $validator = Validator::make($request->all(), [
            'modules'            => ['present', 'array'],
            'modules.*.name'     => ['required', 'string', 'max:100'],
            'modules.*.order'    => ['nullable', 'integer', 'min:1'],
            'modules.*.status'   => ['nullable', 'in:A,I'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        // Verificar que el curso exista
        Course::findOrFail($codcourse);

        $incoming    = $request->input('modules', []);
        $existingIds = CourseModule::where('codcourse', $codcourse)
            ->pluck('codcourse_module')
            ->toArray();
        $keptIds = [];

        foreach ($incoming as $i => $mod) {
            $id   = isset($mod['codcourse_module']) && $mod['codcourse_module'] !== '' ? (int) $mod['codcourse_module'] : null;
            $data = [
                'codcourse' => $codcourse,
                'name'      => trim($mod['name']),
                'order'     => $mod['order'] ?? ($i + 1),
                'status'    => $mod['status'] ?? 'A',
            ];

            if ($id && in_array($id, $existingIds)) {
                CourseModule::where('codcourse_module', $id)->update($data);
                $keptIds[] = $id;
            } else {
                $created   = CourseModule::create($data);
                $keptIds[] = $created->codcourse_module;
            }
        }

        // Eliminar los que ya no están
        $toDelete = array_diff($existingIds, $keptIds);
        if ($toDelete) {
            CourseModule::whereIn('codcourse_module', $toDelete)->delete();
        }

        return response()->json([
            'success'      => true,
            'message'      => 'Módulos guardados correctamente',
            'totalRecords' => CourseModule::count(),
        ]);
    }

    public function records(int $from, int $to, string $keyword = 'null', Request $request)
    {
        $query = CourseModule::with('course')->orderBy('codcourse')->orderBy('order');

        if ($keyword && $keyword !== 'null') {
            $query->where('name', 'ILIKE', "%{$keyword}%");
        }

        $courseId = $request->get('codcourse');
        if ($courseId) {
            $query->where('codcourse', $courseId);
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

    public function show(int $id)
    {
        return response()->json(['success' => true, 'data' => CourseModule::with('course')->findOrFail($id)]);
    }

    public function destroy(int $id)
    {
        try {
            CourseModule::findOrFail($id)->delete();

            return response()->json([
                'success'      => true,
                'message'      => 'Módulo eliminado correctamente',
                'totalRecords' => CourseModule::count(),
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }
}
