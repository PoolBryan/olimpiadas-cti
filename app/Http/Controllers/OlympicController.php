<?php

namespace App\Http\Controllers;

use App\Models\Security\Module;
use App\Models\System\Olympic;
use App\Models\System\Period;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class OlympicController extends Controller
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
            'title' => 'Olimpiadas',
            'title_form' => 'Olimpiada',
            'view' => 'list',
            'controller' => 'olympic',
            'totalRecord' => Olympic::count(),
        ];
        $this->keyword = null;
    }

    public function index()
    {
        $user = Auth::user();
        $data = Olympic::with('period')->orderBy('codolympic', 'DESC')
            ->limit($this->perPage)
            ->get();

        return view('olympic.list', [
            'extend' => $this->extend,
            'data' => $data
        ]);
    }

    public function form($id = null)
    {
        $olympic = $id ? Olympic::find($id) : null;

        $periods = Period::get();
        $this->extend['view'] = 'form';

        return view('olympic.form', [
            'extend' => $this->extend,
            'olympic' => $olympic,
            'periods' => $periods
        ]);
    }

    public function store(Request $request, ?int $id = null)
    {
        $rules = [
            'codperiod'  => [
                'required',
                'integer',
            ],
            'name' => [
                'nullable',
                'string',
                'max:250',
            ],
            'type' => [
                'nullable',
                Rule::in(['escolar', 'universitaria']),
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


            if ($id) {
                $olympic = Olympic::findOrFail($id);
                $olympic->update($data);
                $message = 'Registro actualizado exitosamente';
            } else {
                $olympic = Olympic::create($data);
                $message = 'Registro creado exitosamente';
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $olympic,
                'totalRecords' => Olympic::count(),
                'redirect'     => $request->redirect ?? route('olympic.list')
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
        $query = Olympic::with('period')->orderBy('codolympic', 'DESC');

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

        $query = Olympic::with('period')->orderBy('codolympic', 'DESC');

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
            $olympic = Olympic::findOrFail($id);

            $olympic->delete();

            return response()->json([
                'success' => true,
                'message' => 'Registro eliminado correctamente',
                'totalRecords' => Olympic::count()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar: ' . $e->getMessage()
            ], 500);
        }
    }
}
