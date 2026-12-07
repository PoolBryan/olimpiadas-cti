<?php

namespace App\Http\Controllers;

use App\Models\Security\Module;
use App\Models\System\Period;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PeriodController extends Controller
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
            'title' => 'Periodo',
            'title_form' => 'Periodo',
            'view' => 'list',
            'controller' => 'period',
            'totalRecord' => Period::count(),
        ];
        $this->keyword = null;
    }

    public function index()
    {
        $user = Auth::user();
        $data = Period::orderBy('codperiod', 'DESC')->get();
        return view('period.list', [
            'extend' => $this->extend,
            'data' => $data
        ]);
    }

    public function form($id = null)
    {
        $period = $id ? Period::find($id) : null;
        $this->extend['view'] = 'form';

        return view('period.form', [
            'extend' => $this->extend,
            'period' => $period,
        ]);
    }

    public function store(Request $request, ?int $id = null)
    {
        $rules = [
            'name' => [
                'required',
                'string',
                'max:250',
                Rule::unique('period', 'name')
                    ->ignore($id, 'codperiod'),
            ],
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
            'is_active'  => 'required|boolean',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        try {
            $data = $request->except(['_token']);

            // Si se está activando este período, desactivar todos los demás
            if ($data['is_active']) {
                Period::where('codperiod', '!=', $id ?? 0)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            if ($id) {
                $period = Period::findOrFail($id);
                $period->update($data);
                $message = 'Registro actualizado exitosamente';
            } else {
                $period = Period::create($data);
                $message = 'Registro creado exitosamente';
            }

            return response()->json([
                'success'      => true,
                'message'      => $message,
                'data'         => $period,
                'totalRecords' => Period::count(),
                'redirect'     => $request->redirect ?? route('period.list')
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
        $query = Period::orderBy('codperiod', 'DESC');

        if ($keyword && $keyword !== 'null') {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'ILIKE', "%{$keyword}%");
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

    public function search(Request $request)
    {
        $keyword = $request->input('keyword', '');

        $query = Period::orderBy('codperiod', 'DESC');

        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'ILIKE', "%{$keyword}%");
            });
        }

        $data = $query->limit($this->perPage)->get();
        $total = $query->count();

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
            $period = Period::findOrFail($id);

            if ($period->olympics()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar este período porque tiene olimpiadas asociadas.'
                ], 422);
            }

            $period->delete();

            return response()->json([
                'success'      => true,
                'message'      => 'Registro eliminado correctamente',
                'totalRecords' => Period::count()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar: ' . $e->getMessage()
            ], 500);
        }
    }
}
