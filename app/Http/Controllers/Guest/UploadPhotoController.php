<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Models\Person;
use App\Models\System\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Traits\FilesServerTrait;

class UploadPhotoController extends Controller
{
    use FilesServerTrait;
    public array $extend = [
        'title'      => 'Subir foto',
        'controller' => 'guest',
    ];

    /**
     * Vista principal del formulario de búsqueda
     */
    public function index()
    {
        return view('guest.upload_photo.index', [
            'extend'           => $this->extend,
            'serviceAvailable' => (bool) config('app.guest_photo_upload'),
        ]);
    }

    /**
     * Buscar alumno por DNI / número de documento
     */
    public function search(Request $request)
    {
        if ($closed = $this->serviceClosed()) {
            return $closed;
        }

        $validator = Validator::make($request->all(), [
            'identify_number' => 'required|string|max:12',
        ], [
            'identify_number.required' => 'El número de documento es obligatorio.',
            'identify_number.max'      => 'El documento no puede superar los 12 caracteres.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Buscar persona por número de documento
        $person = Person::where('identify_number', $request->identify_number)->first();

        if (!$person) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró ningún alumno con ese número de documento.',
            ], 404);
        }

        // Verificar que tenga un estudiante con matrícula activa en periodo activo
        $enrollment = Enrollment::with(['student.person', 'course', 'period'])
            ->whereHas('student', function ($q) use ($person) {
                $q->where('codperson', $person->codperson);
            })
            ->whereHas('course', function ($q) {
                $q->where('status', 'A');
            })
            ->whereHas('period', function ($q) {
                $q->where('is_active', true);
            })
            ->latest('codenrollment')
            ->first();

        if (!$enrollment) {
            return response()->json([
                'success' => false,
                'message' => 'El alumno no tiene una matrícula activa en el periodo actual.',
            ], 404);
        }

        $student = $enrollment->student;

        return response()->json([
            'success' => true,
            'data'    => [
                'codenrollment'  => $enrollment->codenrollment,
                'codperson'      => $person->codperson,
                'identify_number' => $person->identify_number,
                'fullname'       => trim("{$person->firstname} {$person->lastname_father} {$person->lastname_mom}"),
                'firstname'      => $person->firstname,
                'lastname_father' => $person->lastname_father,
                'lastname_mom'   => $person->lastname_mom,
                'course'         => $enrollment->course->name  ?? '—',
                'period'         => $enrollment->period->name  ?? '—',
                'has_photo'      => !empty($person->photo),
                'photo_url'      => $person->photo_url,   // accessor del modelo Person
            ],
        ]);
    }

    public function store(Request $request)
    {
        if ($closed = $this->serviceClosed()) {
            return $closed;
        }

        $validator = Validator::make($request->all(), [
            'codperson'           => 'required|integer|exists:person,codperson',
            'identify_number'     => 'required|string|max:12',
            'photo_authorization' => 'accepted',
            'photo'               => 'required|image|mimes:jpeg,png,jpg,webp|max:4096',
        ], [
            'identify_number.required'     => 'Falta el número de documento del alumno.',
            'photo_authorization.accepted' => 'Debes aceptar la autorización de uso de la foto.',
            'codperson.required' => 'Falta el identificador del alumno.',
            'codperson.exists'   => 'El alumno indicado no existe.',
            'photo.required'     => 'Debes seleccionar o tomar una foto.',
            'photo.image'        => 'El archivo debe ser una imagen.',
            'photo.mimes'        => 'Solo se aceptan imágenes JPEG, PNG, JPG o WEBP.',
            'photo.max'          => 'La imagen no debe superar los 4 MB.',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $person = Person::findOrFail($request->codperson);

        // El documento debe coincidir: evita subir fotos a otro alumno cambiando el codperson
        if (!hash_equals((string) $person->identify_number, trim((string) $request->identify_number))) {
            return response()->json([
                'success' => false,
                'message' => 'El documento no coincide con el alumno seleccionado.',
            ], 422);
        }

        if (!empty($person->photo)) {
            return response()->json([
                'success' => false,
                'message' => 'El alumno ya tiene una foto registrada. Contacta al administrador para cambiarla.',
            ], 403);
        }

        try {
            $file          = $request->file('photo');
            $cleanIdentify = preg_replace('/[^A-Za-z0-9]/', '', $person->identify_number);
            $filename      = 'photo_' . $cleanIdentify . '_' . time() . '.webp';

            Log::info('Archivo recibido', [
                'original_name' => $file->getClientOriginalName(),
                'real_path'     => $file->getRealPath(),
                'size'          => $file->getSize(),
                'mime'          => $file->getMimeType(),
            ]);

            $upload = $this->uploadImageAsWebp($file, ['folder' => 'persons'], 82, $filename);

            Log::info('Upload exitoso', $upload);

            $person->photo               = $upload['path'];
            $person->photo_server        = $upload['server'];
            $person->photo_authorization = true;
            $person->photo_authorization_date = now();
            $person->photo_authorization_ip   = $request->ip();
            $person->save();

            return response()->json([
                'success'   => true,
                'message'   => '¡Foto subida correctamente!',
                'photo_url' => $person->photo_url,
            ]);
        } catch (\Exception $e) {
            Log::error('UploadPhotoController@store', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error: ' . $e->getMessage(),
            ], 500);
        }
    }

    /** El servicio público se habilita con GUEST_PHOTO_UPLOAD=true en el .env */
    private function serviceClosed()
    {
        if (config('app.guest_photo_upload')) {
            return null;
        }

        return response()->json([
            'success' => false,
            'message' => 'El servicio de subida de fotos no está disponible en este momento.',
        ], 403);
    }
}
