<?php

namespace App\Http\Controllers;

use App\Models\System\School;
use App\Models\TypeDocumentIdentify;
use App\Models\Gender;
use App\Models\CivilStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Traits\FilesServerTrait;

class SchoolController extends Controller
{
    use FilesServerTrait;

    public ?array $extend = null;
    public ?string $keyword = null;
    protected int $perPage = 10;

    protected $is_super = null;

    public function __construct()
    {
        $this->middleware('module.permission:listar')->only('index');
        $this->middleware('module.permission:editar')->only('form');
        $this->middleware('module.permission:crear')->only(['store']);
        $this->middleware('module.permission:eliminar')->only('destroy');

        $this->extend = [
            'title' => 'Colegios Educativos',
            'title_form' => 'Colegio',
            'view' => 'list',
            'controller' => 'school',
            'totalRecord' => School::count(),
        ];
        $this->keyword = null;
    }

    /**
     * Mostrar lista de registros
     */
    public function index()
    {
        $data = School::get();

        return view('school.list', [
            'extend' => $this->extend,
            'data' => $data
        ]);
    }


    public function form(Request $request, $id = null)
    {
        $school = $id ? School::find($id) : null;
        $this->extend['view'] = 'form';

        return view('school.form', [
            'extend' => $this->extend,
            'school' => $school,
            'redirect' => $request->get('redirect')
        ]);
    }

    /**
     * Guardar o actualizar registro
     */
    public function store(Request $request, ?int $id = null)
    {
        $rules = [
            'name' => 'required|string',
            'description' => 'nullable|string',
            'director' => 'required|string',
            'sudirector' => 'required|string',
            'web_api' => 'required|string',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ];

        Log::info('Inicio de validación', ['request' => $request->all()]);

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            Log::warning('Validación fallida', ['errors' => $validator->errors()]);

            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            Log::info('Validación OK');

            $school = $id ? School::findOrFail($id) : new School();
            Log::info('Modelo cargado', ['id' => $id]);

            // 1. Datos básicos
            $data = $request->except(['logo', '_token']);
            Log::info('Datos base preparados', $data);

            // 2. Manejo de archivos
            $files = ['logo'];


            foreach ($files as $field) {
                if ($request->hasFile($field)) {
                    $file     = $request->file($field);
                    $filename = $field . '_' . time() . '.webp';

                    Log::info("[$field] Archivo recibido", [
                        'filename' => $filename,
                        'tempPath' => $file->getRealPath(),
                        'exists'   => file_exists($file->getRealPath()),
                        'size'     => filesize($file->getRealPath()),
                        'mime'     => $file->getMimeType(),
                    ]);

                    if ($id && $school->$field) {
                        Log::info("[$field] Eliminando archivo anterior", ['path' => $school->$field]);
                        $this->deleteFile($school->$field, $school->{$field . '_server'});
                    }

                    try {
                        Log::info("[$field] Iniciando upload", [
                            'folder'   => 'schools',
                            'filename' => $filename,
                            'primary'  => config('app.files_url_primary'),
                            'fallback' => config('app.files_url_fallback'),
                        ]);

                        $upload = $this->uploadImageAsWebp($file, ['folder' => 'schools'], 82, $filename);

                        Log::info("[$field] Upload exitoso", $upload);

                        $data[$field]             = $upload['path'];
                        $data[$field . '_server'] = $upload['server'];
                    } catch (\Exception $e) {
                        Log::error("[$field] Upload falló", ['error' => $e->getMessage()]);
                        throw $e;
                    }
                } else {
                    Log::info("[$field] No se recibió archivo en el request");
                }
            }
            // Generar slug único
            $baseSlug = Str::slug($request->name);
            $slug = $baseSlug;
            $count = 1;

            while (
                School::where('slug', $slug)
                ->when($id, fn($q) => $q->where('codschool', '!=', $id))
                ->exists()
            ) {
                $slug = $baseSlug . '-' . $count++;
            }

            $data['slug'] = $slug;
            $school->fill($data);
            $school->save();

            return response()->json([
                'success' => true,
                'message' => $id ? 'schoola actualizada correctamente' : 'schoola creada correctamente',
                'data' => $school,
                'totalRecords' => School::count(),
                'redirect' => $request->input('redirect') ?? route('school.list')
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
        $query = School::orderBy('codschool', 'DESC');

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

    /**
     * Buscar registros
     */
    public function search(Request $request)
    {
        $keyword = $request->input('keyword', '');

        $query = School::orderBy('codschool', 'DESC');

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

    /**
     * Obtener un registro específico
     */
    public function show($id)
    {
        try {
            $school = School::findOrFail($id);
            return response()->json([
                'success' => true,
                'data' => $school
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Registro no encontrado'
            ], 404);
        }
    }

    /**
     * Eliminar registro
     */
    public function destroy($id)
    {
        try {
            $school = School::findOrFail($id);

            if ($school->logo) {
                $this->deleteFile($school->logo, $school->logo_server);
            }

            $school->delete();

            return response()->json([
                'success' => true,
                'message' => 'Registro eliminado correctamente',
                'totalRecords' => School::count()
            ]);
        } catch (\Exception $e) {
            // Log del error para depuración
            Log::error('Error eliminando schoola: ' . $e->getMessage(), [
                'id' => $id,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo eliminar el registro.'
            ], 500);
        }
    }

    public function toggleShowResult(Request $request, $id)
    {
        try {
            $school = School::findOrFail($id);

            $school->show_result = $request->boolean('show_result');
            $school->save();

            return response()->json([
                'success' => true,
                'message' => 'Estado actualizado',
                'data' => $school
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar'
            ], 500);
        }
    }
}
