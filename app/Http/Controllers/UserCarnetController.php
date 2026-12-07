<?php

namespace App\Http\Controllers;

use App\Models\Security\User;
use App\Traits\FilesServerTrait;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Generación del carné/fotocheck de USUARIOS (personal del sistema).
 *
 * IMPORTANTE: es un controlador independiente de EnrollmentController
 * (carné de estudiantes) a propósito — otro modelo, otra plantilla,
 * sin tocar nada de lo que ya funciona para matrículas.
 *
 * Plantilla oficial: public/img/carnet_user_template.png (638×1004 px).
 * Las coordenadas de foto/QR/texto en generateCarnetImage() están
 * medidas directamente sobre esa plantilla. Si el diseño cambia más
 * adelante, hay que volver a medir y ajustar esas coordenadas.
 */
class UserCarnetController extends Controller
{
    use FilesServerTrait;

    public function __construct()
    {
        $this->middleware('module.permission:editar')->only(['generate', 'regenerateMassive']);
    }

    /* =============================================
       INDIVIDUAL — generar/regenerar el carné de un usuario
    ============================================= */
    public function generate(int $id)
    {
        try {
            $user = User::with('person')->findOrFail($id);

            if ($user->carnet) {
                $this->deleteFile($user->carnet, $user->carnet_server);
            }

            $carnet = $this->generateCarnetImage($user);

            $user->update([
                'carnet'        => $carnet['path'],
                'carnet_server' => $carnet['server'],
            ]);

            return response()->json([
                'success'    => true,
                'message'    => 'Carné generado correctamente',
                'carnet_url' => $user->fresh()->carnet_url,
            ]);
        } catch (\Exception $e) {
            Log::error('[USER CARNET] generate', ['id' => $id, 'error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Error al generar el carné: ' . $e->getMessage(),
            ], 500);
        }
    }

    /* =============================================
       MASIVO — regenerar el carné de varios usuarios
    ============================================= */
    public function regenerateMassive(Request $request)
    {
        ini_set('memory_limit', '1024M');
        set_time_limit(0);

        try {
            $query = User::with('person');

            $authUser = Auth::user();
            if ($authUser->is_super !== 'Y') {
                $query->where('codprofile', '!=', 1);
            }

            if ($request->select_all) {
                if ($request->search) {
                    $keyword = $request->search;
                    $query->where(function ($q) use ($keyword) {
                        $q->where('username', 'ILIKE', "%{$keyword}%")
                            ->orWhereHas('person', function ($p) use ($keyword) {
                                $p->where('firstname',        'ILIKE', "%{$keyword}%")
                                    ->orWhere('lastname_father', 'ILIKE', "%{$keyword}%")
                                    ->orWhere('lastname_mom',    'ILIKE', "%{$keyword}%")
                                    ->orWhere('identify_number',  'ILIKE', "%{$keyword}%");
                            });
                    });
                }
            } else {
                $ids = json_decode($request->ids, true);
                if (!$ids || !is_array($ids)) {
                    return response()->json(['success' => false, 'message' => 'IDs inválidos'], 400);
                }
                $query->whereIn('coduser', $ids);
            }

            $users = $query->orderBy('coduser')->get();

            if ($users->isEmpty()) {
                return response()->json(['success' => false, 'message' => 'Sin usuarios seleccionados'], 404);
            }

            $ok     = 0;
            $failed = [];

            foreach ($users as $user) {
                try {
                    if (!$user->person) {
                        $failed[] = [
                            'id'     => $user->coduser,
                            'name'   => $user->username,
                            'reason' => 'El usuario no tiene persona asociada',
                        ];
                        continue;
                    }

                    if ($user->carnet) {
                        $this->deleteFile($user->carnet, $user->carnet_server);
                    }

                    $carnet = $this->generateCarnetImage($user);

                    $user->update([
                        'carnet'        => $carnet['path'],
                        'carnet_server' => $carnet['server'],
                    ]);

                    $ok++;
                } catch (\Exception $e) {
                    Log::error('[USER CARNET] regenerateMassive', [
                        'coduser' => $user->coduser,
                        'error'   => $e->getMessage(),
                    ]);
                    $failed[] = [
                        'id'     => $user->coduser,
                        'name'   => $user->username,
                        'reason' => $e->getMessage(),
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'total'   => $users->count(),
                'ok'      => $ok,
                'failed'  => $failed,
                'message' => "Se regeneraron {$ok} de {$users->count()} carnés.",
            ]);
        } catch (\Exception $e) {
            Log::error('[USER CARNET] regenerateMassive fatal', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /* =============================================
       GENERACIÓN DE LA IMAGEN (placeholder, listo para
       reemplazar plantilla/coordenadas cuando llegue el diseño real)
    ============================================= */
    private function generateCarnetImage(User $user): array
    {
        if (!$user->person) {
            throw new \Exception('El usuario no tiene persona asociada');
        }

        $template = public_path('img/carnet_user_template.png');
        if (!file_exists($template)) {
            throw new \Exception('No existe la plantilla de carné de usuario');
        }

        $tempDir = storage_path('app/temp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $manager     = new ImageManager(new Driver());
        $img         = $manager->read($template);
        $fontBold    = resource_path('fonts/Roboto-Bold.ttf');
        $fontRegular = resource_path('fonts/Roboto-Regular.ttf');

        // ── FOTO ─────────────────────────────────────
        // Coordenadas medidas directamente sobre la plantilla oficial
        // (public/img/carnet_user_template.png, 638×1004 px).
        if ($user->person->photo) {
            try {
                $photoUrl = $user->person->photo_url;
                if (!str_starts_with($photoUrl, 'http')) {
                    $photoUrl = url($photoUrl);
                }
                $photoPath = $this->downloadTempImage($photoUrl);
                $img->place(
                    $manager->read($photoPath)->cover(228, 260),
                    'top-left',
                    43,
                    209
                );
                @unlink($photoPath);
            } catch (\Exception $e) {
                Log::warning('[USER CARNET] No se pudo insertar foto', [
                    'error' => $e->getMessage(),
                    'url'   => $user->person->photo_url,
                ]);
            }
        }

        // ── DATOS (junto a cada etiqueta ya impresa en la plantilla) ──
        $firstname = mb_strtoupper(data_get($user, 'person.firstname', ''), 'UTF-8');
        $lastFather = mb_strtoupper(data_get($user, 'person.lastname_father', ''), 'UTF-8');
        $lastMom    = mb_strtoupper(data_get($user, 'person.lastname_mom', ''), 'UTF-8');
        $dni        = (string) ($user->person->identify_number ?? '');
        $role       = mb_strtoupper($user->profile?->name_large ?? '', 'UTF-8');

        // NOMBRES (junto a la etiqueta, y=224)
        $img->text($firstname, 295, 250, function ($f) use ($fontRegular) {
            $f->filename($fontRegular);
            $f->size(19);
            $f->color('#1a1a2e');
            $f->align('left');
            $f->valign('middle');
        });

        // AP. PATERNO (y=282)
        $img->text($lastFather, 295, 310, function ($f) use ($fontRegular) {
            $f->filename($fontRegular);
            $f->size(19);
            $f->color('#1a1a2e');
            $f->align('left');
            $f->valign('middle');
        });

        // AP. MATERNO (y=340)
        $img->text($lastMom, 295, 365, function ($f) use ($fontRegular) {
            $f->filename($fontRegular);
            $f->size(19);
            $f->color('#1a1a2e');
            $f->align('left');
            $f->valign('middle');
        });

        // ROL: (dentro de la caja gris, y=437)
        $img->text($role, 365, 444.5, function ($f) use ($fontRegular) {
            $f->filename($fontRegular);
            $f->size(18);
            $f->color('#1a1a2e');
            $f->align('left');
            $f->valign('middle');
        });

        // ── QR (DNI del personal, para validar identidad) ─────
        $qrTempPath = $this->generateQrTemp($dni ?: $user->username, $user->coduser);
        if ($qrTempPath && file_exists($qrTempPath)) {
            $img->place(
                $manager->read($qrTempPath)->resize(184, 184),
                'top-left',
                388,
                654
            );
            @unlink($qrTempPath);
        }

        // ── GUARDAR → SUBIR → LIMPIAR ─────────────────
        $filename = 'user_' . ($dni ?: $user->coduser) . '_carnet.webp';
        $tempPath = $tempDir . '/' . $filename;

        $img->toWebp(85)->save($tempPath);

        try {
            $upload = $this->uploadFile($tempPath, ['folder' => 'user_carnets'], $filename);
        } finally {
            @unlink($tempPath);
        }

        return $upload;
    }

    private function generateQrTemp(string $data, int $coduser): ?string
    {
        try {
            $tempDir = storage_path('app/temp');
            if (!file_exists($tempDir)) {
                mkdir($tempDir, 0755, true);
            }

            $tempPath = $tempDir . '/qr_user_' . $coduser . '_' . uniqid() . '.png';

            $qrCode = new QrCode(
                data: $data,
                encoding: new Encoding('UTF-8'),
                errorCorrectionLevel: ErrorCorrectionLevel::High,
                size: 350,
                margin: 10
            );

            (new PngWriter())->write($qrCode)->saveToFile($tempPath);

            return $tempPath;
        } catch (\Exception $e) {
            Log::error('[USER CARNET] Error generando QR', [
                'coduser' => $coduser,
                'error'   => $e->getMessage(),
            ]);
            return null;
        }
    }

    private function downloadTempImage(string $url): string
    {
        $tempDir = storage_path('app/temp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $ext      = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
        $tempPath = $tempDir . '/img_' . uniqid() . '.' . $ext;

        $body = $this->filesHttpClient()->timeout(15)->get($url)->body();
        if (empty($body)) {
            throw new \Exception('No se pudo descargar la imagen: ' . $url);
        }

        file_put_contents($tempPath, $body);
        return $tempPath;
    }
}
