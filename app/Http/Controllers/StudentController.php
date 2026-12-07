<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\Person;
use App\Models\System\Student;
use App\Models\System\Enrollment;
use App\Models\System\Period;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Carbon\Carbon;
use App\Exports\StudentExport;
use App\Models\System\School;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class StudentController extends Controller
{
    use \App\Traits\FilesServerTrait;

    public ?array $extend = null;
    public ?string $keyword = null;
    protected int $perPage = 10;

    public function __construct()
    {
        $this->middleware('module.permission:listar')->only('index');
        $this->middleware('module.permission:editar')->only('form');
        $this->middleware('module.permission:crear')->only(['store']);
        $this->middleware('module.permission:eliminar')->only('destroy');

        $this->extend = [
            'title' => 'Estudiantes',
            'title_form' => 'Estudiante',
            'view' => 'list',
            'controller' => 'student',
            'totalRecord' => Student::count(),
        ];
        $this->keyword = null;
    }

    public function index()
    {
        $data = Student::get();

        return view('student.list', [
            'extend' => $this->extend,
            'data' => $data,
        ]);
    }
    public function form(Request $request, $id = null)
    {
        $user = Auth::user();

        $students = $id
            ? Student::with([
                'person',
                'school'
            ])->findOrFail($id)
            : null;

        $persons = Person::get();
        $schools = School::get();

        $this->extend['view'] = 'form';

        return view('student.form', [
            'extend' => $this->extend,
            'students' => $students,
            'persons' => $persons,
            'schools' => $schools,
            'redirect' => $request->get('redirect')
        ]);
    }

    public function store(Request $request, ?int $id = null)
    {
        $rules = [
            'codperson' => [
                'required',
                Rule::exists('person', 'codperson')
            ],
            'codschool' => [
                'required',
                Rule::exists('schools', 'codschool')
            ],
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();

        try {

            $data = $request->all();

            if ($id) {

                $student = Student::findOrFail($id);

                // El carné incluye datos de la persona/colegio: si cambian, se regenera.
                if ($student->carnet) {
                    $this->deleteFile($student->carnet, $student->carnet_server);
                }

                $student->update([
                    'codperson'   => $request->codperson,
                    'codschool' => $request->codschool,
                    'carnet'    => null,
                ]);

                $message = 'Registro actualizado exitosamente';
            } else {

                $student = Student::create([
                    'codperson'   => $request->codperson,
                    'codassignee' => $request->codassignee,
                ]);

                $message = 'Registro creado exitosamente';
            }

            DB::commit();

            return response()->json([
                'success'      => true,
                'message'      => $message,
                'data'         => $student,
                'totalRecords' => Student::count(),
                'redirect'     => $request->redirect ?? route('student.list')
            ]);
        } catch (\Exception $e) {

            DB::rollBack();

            Log::error('Error generando carnet de estudiante', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al guardar el registro'
            ], 500);
        }
    }

    public function records(Request $request, $from, $to, $keyword = null)
    {
        $query = $query = Student::with([
            'person',
            'school',
        ])->orderBy('codstudent', 'DESC');

        // 
        if (!empty($keyword) && $keyword !== 'null') {
            $query->where(function ($q) use ($keyword) {
                $q->where('codstudent', 'ILIKE', "%{$keyword}%")
                    ->orWhereHas('person', function ($p) use ($keyword) {
                        $p->where('firstname', 'ILIKE', "%{$keyword}%")
                            ->orWhere('lastname_father', 'ILIKE', "%{$keyword}%")
                            ->orWhere('identify_number', 'ILIKE', "%{$keyword}%");
                    });
            });
        }

        $total = (clone $query)->count();

        $data = $query
            ->skip($from)
            ->take($to - $from)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $data,
            'total' => $total,
            'from' => $from,
            'to' => $to
        ]);
    }

    public function search(Request $request)
    {
        $keyword = $request->input('keyword', '');
        $user = Auth::user();

        $query = Student::with('person', 'school')
            ->orderBy('codstudent', 'DESC');

        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->where('codstudent', 'ILIKE', "%{$keyword}%")
                    ->orWhereHas('person', function ($p) use ($keyword) {
                        $p->where('firstname', 'ILIKE', "%{$keyword}%")
                            ->orWhere('lastname_father', 'ILIKE', "%{$keyword}%");
                    });
            });
        }

        $total = (clone $query)->count();

        $data = $query->limit($this->perPage)->get();

        return response()->json([
            'success' => true,
            'data' => $data,
            'total' => $total,
            'keyword' => $keyword
        ]);
    }

    public function destroy($id)
    {
        try {

            $student = Student::findOrFail($id);
        /*
            if ($student->carnet) {

                $response = Http::post(
                    config('app.files_url') . '/api/delete',
                    [
                        'path' => $student->carnet
                    ]
                );
            }*/

            $student->delete();

            return response()->json([
                'success' => true,
                'message' => 'Registro eliminado correctamente',
                'totalRecords' => Student::count()
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
