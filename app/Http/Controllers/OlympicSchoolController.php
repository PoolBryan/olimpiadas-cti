<?php

namespace App\Http\Controllers;

use App\Models\System\Olympic;
use App\Models\System\OlympicSchool;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use App\Models\System\School;

class OlympicSchoolController extends Controller
{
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
            'title' => 'Olimpiadas por Colegio',
            'title_form' => 'olimpiada por colegio',
            'view' => 'list',
            'controller' => 'olympic_school',
            'totalRecord' => OlympicSchool::count(),
        ];
        $this->keyword = null;
    }

    public function index()
    {
        $data = OlympicSchool::get();

        return view('olympic_school.list', [
            'extend' => $this->extend,
            'data' => $data,
        ]);
    }
    public function form(Request $request, $id = null)
    {
        $user = Auth::user();

        $olympic_school = $id
            ? OlympicSchool::with([
                'olympic',
                'school'
            ])->findOrFail($id)
            : null;

        $schools = School::get();
        // Solo olimpiadas escolares: las universitarias no se asocian a colegios.
        $olympics = Olympic::where('type', Olympic::TYPE_SCHOOL)->get();

        $this->extend['view'] = 'form';

        return view('olympic_school.form', [
            'extend' => $this->extend,
            'olympic_school' => $olympic_school,
            'olympics' => $olympics,
            'schools' => $schools,
            'redirect' => $request->get('redirect')
        ]);
    }

    public function store(Request $request, ?int $id = null)
    {
        $rules = [
            'codolympic' => [
                'required',
                Rule::exists('olympics', 'codolympic')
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

                $olympic_school = OlympicSchool::findOrFail($id);
                $olympic_school->update([
                    'codolympic'   => $request->codolympic,
                    'codschool' => $request->codschool,
                ]);

                $message = 'Registro actualizado exitosamente';
            } else {

                $olympic_school = OlympicSchool::create([
                    'codolympic'   => $request->codolympic,
                    'codschool' => $request->codschool,
                ]);

                $message = 'Registro creado exitosamente';
            }

            DB::commit();

            return response()->json([
                'success'      => true,
                'message'      => $message,
                'data'         => $olympic_school,
                'totalRecords' => OlympicSchool::count(),
                'redirect'     => $request->redirect ?? route('olympic_school.list')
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
        $query = $query = OlympicSchool::with([
            'olympic',
            'school',
        ])->orderBy('codolympic_school', 'DESC');

        // 
        if (!empty($keyword) && $keyword !== 'null') {
            $query->where(function ($q) use ($keyword) {
                $q->where('codolympic_school', 'ILIKE', "%{$keyword}%")
                    ->orWhereHas('olympic', function ($p) use ($keyword) {
                        $p->where('name', 'ILIKE', "%{$keyword}%");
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

        $query = OlympicSchool::with('person', 'school')
            ->orderBy('codolympic_school', 'DESC');

        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->where('codolympic_school', 'ILIKE', "%{$keyword}%")
                    ->orWhereHas('olympic', function ($p) use ($keyword) {
                        $p->where('name', 'ILIKE', "%{$keyword}%");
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

            $olympic_school = OlympicSchool::findOrFail($id);

            $olympic_school->delete();

            return response()->json([
                'success' => true,
                'message' => 'Registro eliminado correctamente',
                'totalRecords' => OlympicSchool::count()
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function byOlympic($codolympic)
    {
        try {
            $data = OlympicSchool::with('school')
                ->where('codolympic', $codolympic)
                ->get()
                ->map(fn($os) => [
                    'codolympic_school' => $os->codolympic_school,
                    'codschool'         => $os->codschool,
                    'school'            => [
                        'name' => $os->school?->name ?? 'Sin nombre',
                    ],
                ]);

            return response()->json([
                'success' => true,
                'data'    => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
