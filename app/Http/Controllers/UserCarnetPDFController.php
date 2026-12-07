<?php

namespace App\Http\Controllers;

use App\Models\Security\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use TCPDF;

/**
 * Descarga en PDF del carné/fotocheck de USUARIOS (personal).
 * Es el equivalente de CarnetPDFController pero para el modelo User,
 * como controlador aparte para no tocar nada de lo de estudiantes.
 */
class UserCarnetPDFController extends Controller
{
    private array $cache = [];

    /* =====================================================
       INDIVIDUAL
    ===================================================== */

    public function generateCarnet(int $id)
    {
        try {
            $user = User::with(['person'])->findOrFail($id);

            $pdf = $this->createPdf();

            $cardWidth  = 74;
            $cardHeight = 104;

            $pdf->AddPage();
            $this->generateFrontSide($pdf, $user, 10, 10, $cardWidth, $cardHeight);

            $filenamePart = $user->person->identify_number ?? $user->username;

            return $this->pdfResponse(
                $pdf,
                'carnet_usuario_' . $filenamePart . '.pdf'
            );
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al generar carné: ' . $e->getMessage()
            ], 500);
        }
    }

    /* =====================================================
       MASIVO
    ===================================================== */

    public function generateMassiveCarnets(Request $request)
    {
        ini_set('memory_limit', '1024M');
        set_time_limit(0);

        try {
            $query = User::with(['person']);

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
                                    ->orWhere('lastname_mom',    'ILIKE', "%{$keyword}%");
                            });
                    });
                }

                if ($request->codprofile) {
                    $query->where('codprofile', $request->codprofile);
                }
            } else {

                $ids = json_decode($request->ids, true);

                if (!$ids || !is_array($ids)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'IDs inválidos'
                    ], 400);
                }

                $query->whereIn('coduser', $ids);
            }

            if (!$query->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sin usuarios'
                ], 404);
            }

            $pdf = $this->createPdf();
            $cardWidth  = 74;
            $cardHeight = 104;
            $spacing    = 5;

            // Con 74×104mm por carné, en A4 portrait (210×297mm) solo
            // entran 2 columnas × 2 filas (3 columnas ya no caben: 3×74+2×5=232mm > 210mm).
            $cols    = 2;
            $rows    = 2;
            $perPage = $cols * $rows;

            $totalBlockWidth  = ($cols * $cardWidth)  + (($cols - 1) * $spacing);
            $totalBlockHeight = ($rows * $cardHeight) + (($rows - 1) * $spacing);
            $startX = floor((210 - $totalBlockWidth)  / 2);
            $startY = floor((297 - $totalBlockHeight) / 2);

            $index = 0;

            $query->orderBy('coduser')
                ->chunk(100, function ($users) use (
                    &$index,
                    $pdf,
                    $cardWidth,
                    $cardHeight,
                    $spacing,
                    $cols,
                    $rows,
                    $perPage,
                    $startX,
                    $startY
                ) {
                    foreach ($users as $user) {

                        if ($index % $perPage === 0) {
                            $pdf->AddPage();
                        }

                        $pos = $index % $perPage;
                        $col = $pos % $cols;
                        $row = floor($pos / $cols);

                        $x = $startX + ($col * ($cardWidth + $spacing));
                        $y = $startY + ($row * ($cardHeight + $spacing));

                        $this->generateFrontSide(
                            $pdf,
                            $user,
                            $x,
                            $y,
                            $cardWidth,
                            $cardHeight
                        );

                        $index++;

                        if ($index % 20 === 0) {
                            gc_collect_cycles();
                        }
                    }
                });

            return $this->pdfResponse(
                $pdf,
                'carnets_usuarios_' . now()->format('Ymd_His') . '.pdf'
            );
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /* =====================================================
       PDF CORE
    ===================================================== */

    private function createPdf(): TCPDF
    {
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

        $pdf->SetCreator(config('app.name'));
        $pdf->SetAuthor(config('app.name'));
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(false);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        return $pdf;
    }

    private function pdfResponse(TCPDF $pdf, string $filename)
    {
        return response(
            $pdf->Output($filename, 'S'),
            200
        )->header('Content-Type', 'application/pdf');
    }

    /* =====================================================
       CARNET
    ===================================================== */

    private function generateFrontSide(
        TCPDF $pdf,
        User $user,
        $x,
        $y,
        $width,
        $height
    ): void {

        $localPath = $this->resolveLocalPath($user->carnet_url);

        if ($localPath) {
            $pdf->Image(
                $localPath,
                $x,
                $y,
                $width,
                $height,
                '',
                '',
                '',
                false,
                300,
                '',
                false,
                false,
                0,
                false,
                false,
                false
            );
        } else {
            $pdf->Rect($x, $y, $width, $height);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->SetXY($x, $y + ($height / 2));
            $pdf->Cell($width, 5, 'Carné no generado', 0, 0, 'C');
        }
    }

    /* =====================================================
       IMÁGENES
    ===================================================== */

    private function resolveLocalPath(?string $url): ?string
    {
        if (!$url) return null;

        if (isset($this->cache[$url])) {
            return $this->cache[$url];
        }

        try {
            $ext  = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'png';
            $temp = storage_path('app/temp/' . md5($url) . '.' . $ext);

            if (!file_exists($temp)) {
                $response = Http::timeout(20)->get($url);

                if (!$response->successful()) {
                    return null;
                }

                if (!is_dir(dirname($temp))) {
                    mkdir(dirname($temp), 0755, true);
                }

                file_put_contents($temp, $response->body());
            }

            $this->cache[$url] = $temp;
            return $temp;
        } catch (\Exception $e) {
            Log::error('Error descargando imagen carnet usuario', [
                'url'   => $url,
                'error' => $e->getMessage()
            ]);

            return null;
        }
    }
}
