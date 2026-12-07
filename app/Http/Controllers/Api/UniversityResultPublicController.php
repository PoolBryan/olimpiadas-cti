<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Career;
use App\Models\Cycle;
use App\Models\System\Olympic;
use App\Models\System\University;
use App\Models\System\UniversityResult;
use Illuminate\Http\Request;

/**
 * API pública de LECTURA para resultados de olimpiadas UNIVERSITARIAS.
 * Equivalente a ResultPublicController (colegios), pero para carrera+ciclo.
 * No modifica nada de lo escolar — controlador aparte, mismo criterio
 * usado en todo el resto de este módulo universitario.
 */
class UniversityResultPublicController extends Controller
{
    /* =============================================
       HELPER PRIVADO — Olimpiada universitaria del período activo
    ============================================= */
    private function activeOlympic(): ?Olympic
    {
        return Olympic::where('type', Olympic::TYPE_UNIVERSITY)
            ->whereHas('period', fn($q) => $q->where('is_active', true))
            ->orderByDesc('codolympic')
            ->first();
    }

    /* =============================================
       GET /public/university/active
       Olimpiada universitaria del período activo (una sola).
    ============================================= */
    public function active()
    {
        $olympic = $this->activeOlympic();

        if (!$olympic) {
            return response()->json([
                'success' => false,
                'message' => 'No hay una olimpiada universitaria activa en este momento.',
            ], 404);
        }

        $university = University::first();

        return response()->json([
            'success' => true,
            'data'    => [
                'id'       => $olympic->codolympic,
                'nombre'   => $olympic->name,
                'edicion'  => $olympic->period?->name,
                'organiza' => $university?->name ?? 'Universidad',
                'estado'   => 'activa',
            ],
        ]);
    }

    /* =============================================
       GET /public/university/filters
       Datos para los selectores (olimpiadas, carreras, ciclos).
       Si se pasa codperiod, filtra las olimpiadas a ese período.
    ============================================= */
    public function filters(Request $request)
    {
        $codperiod = $request->query('codperiod');

        $olympicsQuery = Olympic::with('period')
            ->where('type', Olympic::TYPE_UNIVERSITY)
            ->orderByDesc('codolympic');

        if (!empty($codperiod)) {
            $olympicsQuery->whereHas('period', fn($q) => $q->where('codperiod', $codperiod));
        }

        $olympics = $olympicsQuery->get(['codolympic', 'codperiod', 'name']);

        $careers = Career::where('status', 'A')->orderBy('name_large')->get(['codcareer', 'name_large', 'name_short']);
        $cycles  = Cycle::orderBy('order')->orderBy('name_large')->get(['codcycle', 'name_large', 'name_short']);

        return response()->json([
            'success' => true,
            'data'    => [
                'olympics' => $olympics,
                'careers'  => $careers,
                'cycles'   => $cycles,
            ],
        ]);
    }

    /* =============================================
       GET /public/university/results
       Listado paginado con filtros opcionales.
    ============================================= */
    public function results(Request $request)
    {
        $perPage   = min((int) $request->query('per_page', 20), 100);
        $codperiod = $request->query('codperiod');
        $olympicId = $request->query('codolympic');
        $careerId  = $request->query('codcareer');
        $cycleId   = $request->query('codcycle');
        $keyword   = $request->query('keyword');

        $query = UniversityResult::with('olympic.period', 'person', 'career', 'cycle')
            ->orderByDesc('score')
            // En empate de puntaje, prioriza beca completa > media beca > sin beca.
            ->orderByRaw("CASE type_scholarship WHEN 'BC' THEN 1 WHEN 'BM' THEN 2 ELSE 3 END")
            ->orderBy('position');

        if (!empty($codperiod)) {
            $query->whereHas('olympic', fn($q) => $q->whereHas('period', fn($p) => $p->where('codperiod', $codperiod)));
        }
        if (!empty($olympicId)) {
            $query->where('codolympic', $olympicId);
        }
        if (!empty($careerId)) {
            $query->where('codcareer', $careerId);
        }
        if (!empty($cycleId)) {
            $query->where('codcycle', $cycleId);
        }
        if (!empty($keyword)) {
            $query->whereHas(
                'person',
                fn($p) => $p->where('firstname',       'ILIKE', "%{$keyword}%")
                    ->orWhere('lastname_father', 'ILIKE', "%{$keyword}%")
                    ->orWhere('lastname_mom',    'ILIKE', "%{$keyword}%")
                    ->orWhere('identify_number', 'ILIKE', "%{$keyword}%")
            );
        }

        $paginated = $query->paginate($perPage);
        $items     = $paginated->getCollection()->map(fn($r) => $this->formatResult($r));

        return response()->json([
            'success'    => true,
            'data'       => $items,
            'pagination' => [
                'total'        => $paginated->total(),
                'per_page'     => $paginated->perPage(),
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
            ],
        ]);
    }

    /* =============================================
       GET /public/university/results/search
       Búsqueda exacta por DNI.
    ============================================= */
    public function searchByDni(Request $request)
    {
        $dni = trim($request->query('dni', ''));

        if (empty($dni)) {
            return response()->json(['success' => false, 'message' => 'El parámetro dni es requerido.'], 422);
        }

        $results = UniversityResult::with('olympic.period', 'person', 'career', 'cycle')
            ->whereHas('person', fn($p) => $p->where('identify_number', $dni))
            ->orderByDesc('codolympic')
            ->get();

        if ($results->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No se encontraron resultados para ese DNI.'], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $results->map(fn($r) => $this->formatResult($r)),
        ]);
    }

    /* =============================================
       HELPER — Formato de respuesta estandarizado
       El DNI siempre se enmascara (ej: 7283****), igual que en
       ResultPublicController.
    ============================================= */
    private function formatResult(UniversityResult $r): array
    {
        $dni = $r->person?->identify_number ?? '';

        $dniMasked = preg_match('/^\d{8}$/', $dni)
            ? substr($dni, 0, 4) . '****'
            : $dni;

        return [
            'id'               => $r->coduniversity_result,
            'position'         => $r->position,
            'score'            => $r->score,
            'type_scholarship' => $r->type_scholarship,
            'participant'      => [
                'dni'      => $dniMasked,
                'fullname' => trim(
                    $r->person?->lastname_father . ' ' .
                        $r->person?->lastname_mom    . ' ' .
                        $r->person?->firstname
                ),
            ],
            'olympic' => $r->olympic?->name,
            'period'  => $r->olympic?->period?->name,
            'career'  => $r->career?->name_large,
            'cycle'   => $r->cycle?->name_large,
        ];
    }
}

