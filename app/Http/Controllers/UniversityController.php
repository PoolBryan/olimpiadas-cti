<?php

namespace App\Http\Controllers;

use App\Models\System\University;
use App\Traits\FilesServerTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class UniversityController extends Controller
{
    use FilesServerTrait;

    public ?array $extend = null;
    protected int $perPage = 10;

    public function __construct()
    {
        $this->middleware('module.permission:listar')->only('index');
        $this->middleware('module.permission:editar')->only('form');
        $this->middleware('module.permission:crear')->only(['store']);
        $this->middleware('module.permission:eliminar')->only('destroy');

        $this->extend = [
            'title'       => 'Universidad',
            'title_form'  => 'Universidad',
            'view'        => 'list',
            'controller'  => 'university',
            'totalRecord' => University::count(),
        ];
    }

    public function index()
    {
        $data = University::orderBy('coduniversity', 'DESC')->limit($this->perPage)->get();

        return view('university.list', [
            'extend' => $this->extend,
            'data'   => $data,
        ]);
    }

    public function form($id = null)
    {
        $university = $id ? University::find($id) : null;
        $this->extend['view'] = 'form';

        return view('university.form', [
            'extend'     => $this->extend,
            'university' => $university,
        ]);
    }

    public function store(Request $request, ?int $id = null)
    {
        $rules = [
            'name'        => ['required', 'string', 'max:250'],
            'description' => ['nullable', 'string'],
            'director'    => ['nullable', 'string', 'max:250'],
            'logo'        => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $university = $id ? University::findOrFail($id) : new University();
            $data = $request->only(['name', 'description', 'director']);

            if ($request->hasFile('logo')) {
                if ($id && $university->logo) {
                    $this->deleteFile($university->logo, $university->logo_server);
                }

                $filename = 'university_logo_' . time() . '.webp';
                $upload   = $this->uploadImageAsWebp($request->file('logo'), ['folder' => 'universities'], 82, $filename);

                $data['logo']        = $upload['path'];
                $data['logo_server'] = $upload['server'];
            }

            $university->fill($data);
            $university->save();

            return response()->json([
                'success'      => true,
                'message'      => $id ? 'Universidad actualizada correctamente' : 'Universidad creada correctamente',
                'data'         => $university,
                'totalRecords' => University::count(),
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
        $query = University::orderBy('coduniversity', 'DESC');

        if ($keyword && $keyword !== 'null') {
            $query->where('name', 'ILIKE', "%{$keyword}%");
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

        $query = University::orderBy('coduniversity', 'DESC');

        if (!empty($keyword)) {
            $query->where('name', 'ILIKE', "%{$keyword}%");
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
            $university = University::findOrFail($id);

            if ($university->logo) {
                $this->deleteFile($university->logo, $university->logo_server);
            }

            $university->delete();

            return response()->json([
                'success'      => true,
                'message'      => 'Registro eliminado correctamente',
                'totalRecords' => University::count(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar: ' . $e->getMessage(),
            ], 500);
        }
    }
}
