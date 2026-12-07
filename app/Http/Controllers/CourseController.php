<?php

namespace App\Http\Controllers;

use App\Models\Level;
use App\Models\Security\Profile;
use App\Models\System\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class CourseController extends Controller
{
    public ?array $extend = null;
    public ?string $keyword = null;
    protected int $perPage = 10;

    public function __construct()
    {   /*
        $this->middleware('module.permission:listar')->only('index');
        $this->middleware('module.permission:editar')->only('form');
        $this->middleware('module.permission:crear')->only(['store']);
        $this->middleware('module.permission:eliminar')->only('destroy');*/

        $this->extend = [
            'title' => 'Cursos',
            'title_form' => 'curso',
            'view' => 'list',
            'controller' => 'course',
            'totalRecord' => Course::count(),
        ];
        $this->keyword = null;
    }

    public function index()
    {
        $user = Auth::user();
        $data = Course::orderBy('codcourse', 'DESC')
            ->limit($this->perPage)
            ->get();

        return view('course.list', [
            'extend' => $this->extend,
            'data' => $data
        ]);
    }

    public function form($id = null)
    {
        $course = $id ? Course::find($id) : null;
        $levels = Level::all();
        $this->extend['view'] = 'form';

        return view('course.form', [
            'extend' => $this->extend,
            'course' => $course,
            'levels' => $levels,
        ]);
    }

    public function store(Request $request, ?int $id = null)

    {
        $rules = [
            'codlevel' => [
                'required',
                'integer',
            ],
            'name' => [
                'required',
                'string',
                'max:250',
                // El nombre no es único: puede haber varios cursos con el mismo
                // nombre pero distinto código (que sí es el identificador único).
            ],
            'code' => [
                'required',
                'string',
                'max:10',
                Rule::unique('courses', 'code')->ignore($id, 'codcourse')
            ],
            'wallpaper' => [
                'required',
                'string',
                'max:250',
            ],
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $data = $request->except(['_token']);
            $data['slug'] = Str::slug($request->name);

            if ($id) {
                $course = Course::findOrFail($id);
                $course->update($data);
                $message = 'Registro actualizado exitosamente';
            } else {
                $course = Course::create($data);
                $message = 'Registro creado exitosamente';
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $course,
                'totalRecords' => Course::count()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al guardar: ' . $e->getMessage()
            ], 500);
        }
    }

    public function records(int $from, int $to, string $keyword = 'null')
    {
        $query = Course::with('level')->orderBy('codcourse', 'DESC');

        if ($keyword && $keyword !== 'null') {
            $query->where(function ($q) use ($keyword) {
                $q->where('name_large', 'ILIKE', "%{$keyword}%")
                    ->orWhere('name_short', 'ILIKE', "%{$keyword}%");
            });
        }

        $total = $query->count();
        $data = $query->skip($from)->take($to - $from)->get();

        return response()->json([
            'success' => true,
            'data' => $data,
            'total' => $total,
            'from' => $from,
            'to' => $to
        ]);
    }

    public function destroy(int $id)
    {
        try {
            $course = Course::findOrFail($id);
            $course->delete();

            return response()->json([
                'success' => true,
                'message' => 'Registro eliminado correctamente',
                'totalRecords' => Course::count()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar: ' . $e->getMessage()
            ], 500);
        }
    }

    public function toggleShowActive(Request $request, int $id)
    {
        try {
            $course = Course::findOrFail($id);

            $course->status = $request->boolean('show_result') ? 'A' : 'I';
            $course->save();

            return response()->json([
                'success' => true,
                'message' => 'Estado actualizado',
                'data' => $course
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar'
            ], 500);
        }
    }
}
