<?php

namespace App\Http\Controllers;

use App\Models\Cycle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CycleController extends Controller
{
    public ?array $extend = null;
    protected int $perPage = 10;

    public function __construct()
    {
        $this->middleware('module.permission:listar')->only('index');
        $this->middleware('module.permission:editar')->only('form');
        $this->middleware('module.permission:crear')->only(['store']);
        $this->middleware('module.permission:eliminar')->only('destroy');

        $this->extend = [
            'title'       => 'Ciclos Universitarios',
            'title_form'  => 'Ciclo',
            'view'        => 'list',
            'controller'  => 'cycle',
            'totalRecord' => Cycle::count(),
        ];
    }

    public function index()
    {
        $data = Cycle::orderBy('order')->orderBy('name_large')->limit($this->perPage)->get();

        return view('cycle.list', [
            'extend' => $this->extend,
            'data'   => $data,
        ]);
    }

    public function form($id = null)
    {
        $cycle = $id ? Cycle::find($id) : null;
        $this->extend['view'] = 'form';

        return view('cycle.form', [
            'extend' => $this->extend,
            'cycle'  => $cycle,
        ]);
    }

    public function store(Request $request, ?int $id = null)
    {
        $rules = [
            'name_large' => [
                'required',
                'string',
                'max:250',
                Rule::unique('cycle', 'name_large')->ignore($id, 'codcycle'),
            ],
            'name_short' => ['nullable', 'string', 'max:50'],
            'order'      => ['nullable', 'integer'],
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $data = $request->only(['name_large', 'name_short', 'order']);
            $data['order'] = $request->input('order', 0);

            if ($id) {
                $cycle = Cycle::findOrFail($id);
                $cycle->update($data);
                $message = 'Ciclo actualizado correctamente';
            } else {
                $cycle = Cycle::create($data);
                $message = 'Ciclo creado correctamente';
            }

            return response()->json([
                'success'      => true,
                'message'      => $message,
                'data'         => $cycle,
                'totalRecords' => Cycle::count(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al guardar: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function records(int $from, int $to, string $keyword = 'null')
    {
        $query = Cycle::orderBy('order')->orderBy('name_large');

        if ($keyword && $keyword !== 'null') {
            $query->where(function ($q) use ($keyword) {
                $q->where('name_large', 'ILIKE', "%{$keyword}%")
                    ->orWhere('name_short', 'ILIKE', "%{$keyword}%");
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

    public function search(Request $request)
    {
        $keyword = $request->input('keyword', '');

        $query = Cycle::orderBy('order')->orderBy('name_large');

        if (!empty($keyword)) {
            $query->where('name_large', 'ILIKE', "%{$keyword}%");
        }

        $data = $query->limit($this->perPage)->get();

        return response()->json([
            'success' => true,
            'data'    => $data,
            'keyword' => $keyword,
        ]);
    }

    public function destroy($id)
    {
        try {
            $cycle = Cycle::findOrFail($id);
            $cycle->delete();

            return response()->json([
                'success'      => true,
                'message'      => 'Registro eliminado correctamente',
                'totalRecords' => Cycle::count(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar: ' . $e->getMessage(),
            ], 500);
        }
    }
}
