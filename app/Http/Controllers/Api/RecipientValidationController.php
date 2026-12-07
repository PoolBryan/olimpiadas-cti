<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\System\Olympic;
use App\Models\System\Period;
use App\Models\System\Result;
use Carbon\Carbon;
use Illuminate\Http\Request;

class RecipientValidationController extends Controller
{
    /* =============================================
       HELPER PRIVADO — Olimpiada del período activo
       (mismo criterio que ResultPublicController::activeOlympic)
    ============================================= */
    private function activeOlympic(): ?Olympic
    {
        $activePeriod = Period::where('is_active', true)->first();

        if (!$activePeriod) {
            return null;
        }

        return Olympic::where('codperiod', $activePeriod->codperiod)
            ->orderBy('name')
            ->first();
    }

    private const SCHOLARSHIP_LABELS = [
        'BC' => 'Beca Completa',
        'BM' => 'Media Beca',
    ];

    /* =============================================
       GET /api/public/validate_recipient/{dni}
       Valida si un estudiante tiene una beca vigente
       (periodo y olimpiada activos actualmente)
    ============================================= */

    /**
     * @OA\Get(
     *     path="/public/validate_recipient/{dni}",
     *     operationId="validateRecipient",
     *     tags={"Becas"},
     *     summary="Validar beca vigente de un estudiante",
     *     description="Dado el DNI de un estudiante, indica si cuenta con una beca vigente (Beca Completa o Media Beca) en la olimpiada del período académico activo.",
     *     security={{"ApiKeyAuth":{}}},
     *
     *     @OA\Parameter(
     *         name="dni",
     *         in="path",
     *         required=true,
     *         description="DNI del estudiante",
     *         @OA\Schema(type="string", example="72839145")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Operación exitosa. Revisar 'vigente' para saber si la beca aplica.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="vigente", type="boolean", example=true),
     *                 @OA\Property(property="dni", type="string", example="72839145"),
     *                 @OA\Property(property="fullname", type="string", example="Juan Pérez López"),
     *                 @OA\Property(
     *                     property="scholarship",
     *                     type="object",
     *                     nullable=true,
     *                     @OA\Property(property="type", type="string", example="BC"),
     *                     @OA\Property(property="label", type="string", example="Beca Completa")
     *                 ),
     *                 @OA\Property(property="olympic", type="string", example="Olimpiada Matemática 2026"),
     *                 @OA\Property(property="period", type="string", example="2026-1"),
     *                 @OA\Property(property="school", type="string", example="I.E. Los Próceres"),
     *                 @OA\Property(property="grade", type="string", example="Cuarto"),
     *                 @OA\Property(property="section", type="string", example="A")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="No hay olimpiada activa, o no se encontró un resultado del estudiante en la olimpiada vigente"),
     *     @OA\Response(response=422, description="El DNI es requerido"),
     *     @OA\Response(response=401, description="API Key inválida o ausente")
     * )
     */
    public function validateRecipient(Request $request, ?string $dni = null)
    {
        $dni = trim($dni ?? $request->query('dni', ''));

        if (empty($dni)) {
            return response()->json([
                'success' => false,
                'message' => 'El DNI es requerido.',
            ], 422);
        }

        $olympic = $this->activeOlympic();

        if (!$olympic) {
            return response()->json([
                'success' => false,
                'message' => 'No hay una olimpiada activa en este momento.',
            ], 404);
        }

        // Resultado del estudiante dentro de la olimpiada del período activo
        $result = Result::with(
            'olympic_school.olympic.period',
            'olympic_school.school',
            'student.person',
            'grade',
            'section'
        )
            ->whereHas('student.person', fn($p) => $p->where('identify_number', $dni))
            ->whereHas('olympic_school', fn($q) => $q->where('codolympic', $olympic->codolympic))
            ->first();

        if (!$result) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró un registro para este DNI en la olimpiada vigente.',
            ], 404);
        }

        $person   = $result->student?->person;
        $fullname = trim(
            ($person?->firstname ?? '') . ' ' .
                ($person?->lastname_father ?? '') . ' ' .
                ($person?->lastname_mom ?? '')
        );

        $scholarshipType = $result->type_scholarship;
        $hasScholarship  = in_array($scholarshipType, ['BC', 'BM'], true);

        // La beca solo es vigente dentro del rango de fechas del período
        // (start_date / end_date); end_date es la fecha máxima de vigencia.
        $period       = $result->olympic_school?->olympic?->period;
        $today        = Carbon::now()->startOfDay();
        $withinPeriod = true;

        if ($period?->end_date && $today->gt(Carbon::parse($period->end_date)->endOfDay())) {
            $withinPeriod = false;
        }
        if ($period?->start_date && $today->lt(Carbon::parse($period->start_date)->startOfDay())) {
            $withinPeriod = false;
        }

        $vigente = $hasScholarship && $withinPeriod;

        return response()->json([
            'success' => true,
            'data'    => [
                'vigente'     => $vigente,
                'dni'         => $person?->identify_number ?? $dni,
                'fullname'    => $fullname,
                'scholarship' => $hasScholarship ? [
                    'type'  => $scholarshipType,
                    'label' => self::SCHOLARSHIP_LABELS[$scholarshipType] ?? $scholarshipType,
                    'expired' => !$withinPeriod,
                ] : null,
                'olympic'     => $result->olympic_school?->olympic?->name,
                'period'      => $period?->name,
                'valid_from'  => $period?->start_date,
                'valid_until' => $period?->end_date,
                'school'      => $result->olympic_school?->school?->name,
                'grade'       => ucfirst($result->grade?->name_large ?? ''),
                'section'     => $result->section?->name_large,
            ],
        ]);
    }
}
