<?php

namespace App\Http\Controllers;

use App\Models\Career;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CareerController extends Controller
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
            'title'       => 'Carreras Universitarias',
            'title_form'  => 'Carrera',
            'view'        => 'list',
            'controller'  => 'career',
            'totalRecord' => Career::count(),
        ];
    }

    public function index()
    {
        $data = Career::orderBy('name_large')->limit($this->perPage)->get();

        return view('career.list', [
            'extend' => $this->extend,
            'data'   => $data,
        ]);
    }

    public function form($id = null)
    {
        $career = $id ? Career::find($id) : null;
        $this->extend['view'] = 'form';

        return view('career.form', [
            'extend' => $this->extend,
            'career' => $career,
        ]);
    }

    public function store(Request $request, ?int $id = null)
    {
        $rules = [
            'name_large' => [
                'required',
                'string',
                'max:250',
                Rule::unique('career', 'name_large')->ignore($id, 'codcareer'),
            ],
            'name_short' => ['nullable', 'string', 'max:50'],
            'status'     => ['nullable', Rule::in(['A', 'I'])],
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $data = $request->only(['name_large', 'name_short']);
            $data['status'] = $request->input('status', 'A');

            if ($id) {
                $career = Career::findOrFail($id);
                $career->update($data);
                $message = 'Carrera actualizada correctamente';
            } else {
                $career = Career::create($data);
                $message = 'Carrera creada correctamente';
            }

            return response()->json([
                'success'      => true,
                'message'      => $message,
                'data'         => $career,
                'totalRecords' => Career::count(),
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
        $query = Career::orderBy('name_large');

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

        $query = Career::orderBy('name_large');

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
            $career = Career::findOrFail($id);
            $career->delete();

            return response()->json([
                'success'      => true,
                'message'      => 'Registro eliminado correctamente',
                'totalRecords' => Career::count(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar: ' . $e->getMessage(),
            ], 500);
        }
    }
}
