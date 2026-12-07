<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\Security\User;
use App\Models\System\Course;
use App\Models\System\GradeSchedule;
use App\Models\System\Schedules;
use App\Models\System\UserCourse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UserCourseController extends Controller
{
    public $extend = null;
    protected $perPage = 10;

    public function __construct()
    {
        $this->middleware('module.permission:listar')->only('index');
        $this->middleware('module.permission:crear')->only('store');
        $this->middleware('module.permission:eliminar')->only('destroy');

        $this->extend = [
            'title'       => 'Usuarios por ursos',
            'title_form'  => 'Asignación de cursos a usuario',
            'view' => 'list',
            'controller'  => 'user_course',
            'totalRecord' => UserCourse::count(),
        ];
    }

    public function index()
    {
        $data = UserCourse::with('user', 'course')
            ->limit($this->perPage)
            ->get();

        $users    = User::with('person')->orderBy('coduser')->get();
        $courses = Course::orderBy('name')->get();

        return view('user_course.list', [
            'extend'    => $this->extend,
            'data'      => $data,
            'users'    => $users,
            'courses' => $courses,
        ]);
    }

    public function form(Request $request, $id = null)
    {
        $user_course = $id ? UserCourse::find($id) : null;
        $users    = User::with('person')->orderBy('coduser')->get();
        $courses = Course::orderBy('name')->get();

        $this->extend['view'] = 'form';

        return view('user_course.form', [
            'extend'    => $this->extend,
            'user_course'      => $user_course,
            'users'    => $users,
            'courses' => $courses,
        ]);
    }

    public function store(Request $request, $id = null)
    {
        $validator = Validator::make($request->all(), [
            'coduser' => ['required', 'integer', 'exists:user,coduser'],
            'codcourse' => [
                'required',
                'integer',
                'exists:courses,codcourse',
                Rule::unique('user_course')
                    ->where(function ($query) use ($request) {
                        return $query->where('coduser', $request->coduser);
                    })
                    ->ignore($id, 'coduser_course') 
            ],
        ], [
            'codcourse.unique' => 'Este usuario ya tiene asignado este curso.'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        try {

            $data = $request->except(['_token']);

            if ($id) {
                $modules = UserCourse::findOrFail($id);
                $modules->update($data);
                $message = 'Registro actualizado exitosamente';
            } else {
                $modules = UserCourse::create($data);
                $message = 'Registro creado exitosamente';
            }

            $data = UserCourse::with('user.person', 'course')->get();

            return response()->json([
                'success' => true,
                'message' => $message,
                'data'    => $data,
                'totalRecords' => UserCourse::count(),
                'redirect' => route('user_course.list'),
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
        $query = UserCourse::with('user.person', 'course')
            ->orderBy('coduser_course', 'DESC');

        if ($keyword && $keyword !== 'null') {
            $query->where(function ($q) use ($keyword) {
                $q->whereHas(
                    'user.person',
                    fn($g) =>
                    $g->where('firstname', 'ILIKE', "%{$keyword}%")
                        ->orWhere('lastname_father', 'ILIKE', "%{$keyword}%")
                )->orWhereHas(
                    'course',
                    fn($c) =>
                    $c->where('name', 'ILIKE', "%{$keyword}%")
                );
            });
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

    public function destroy($id)
    {
        try {
            UserCourse::findOrFail($id)->delete();

            return response()->json([
                'success'      => true,
                'message'      => 'Asignación eliminada correctamente',
                'totalRecords' => UserCourse::count(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar: ' . $e->getMessage()
            ], 500);
        }
    }
}
