<?php

namespace App\Http\Controllers;

use App\Models\Career;
use App\Models\Cycle;
use App\Models\Person;
use App\Models\System\Olympic;
use App\Models\System\UniversityResult;
use App\Mail\UniversityResultWinnerMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\UniversityResultExport;
use App\Exports\UniversityResultScholarshipExport;

class UniversityResultController extends Controller
{
    public ?array $extend = null;
    protected int $perPage = 10;

    public function __construct()
    {
        $this->middleware('module.permission:listar')->only('index');
        $this->middleware('module.permission:editar')->only(['form', 'sendEmail']);
        $this->middleware('module.permission:crear')->only(['store']);
        $this->middleware('module.permission:eliminar')->only('destroy');

        $this->extend = [
            'title'       => 'Resultados Universitarios',
            'title_form'  => 'Resultado Universitario',
            'view'        => 'list',
            'controller'  => 'university_result',
            'totalRecord' => UniversityResult::count(),
        ];
    }

    /* =============================================
       INDEX
    ============================================= */
    public function index()
    {
        return view('university_result.list', [
            'extend'   => $this->extend,
            'olympics' => Olympic::where('type', Olympic::TYPE_UNIVERSITY)->orderByDesc('codolympic')->get(),
            'careers'  => Career::where('status', 'A')->orderBy('name_large')->get(),
            'cycles'   => Cycle::orderBy('order')->orderBy('name_large')->get(),
        ]);
    }

    public function records($from, $to, $keyword = null, Request $request = null)
    {
        $request = $request ?? request();

        $query = UniversityResult::with(['person', 'career', 'cycle', 'olympic'])
            ->orderByDesc('score');

        if (!empty($keyword) && $keyword !== 'null') {
            $query->whereHas('person', fn($p) => $p
                ->where('firstname', 'ILIKE', "%{$keyword}%")
                ->orWhere('lastname_father', 'ILIKE', "%{$keyword}%")
                ->orWhere('identify_number', 'ILIKE', "%{$keyword}%"));
        }

        if ($olympic = $request->get('olympic')) {
            $query->where('codolympic', $olympic);
        }
        if ($career = $request->get('career')) {
            $query->where('codcareer', $career);
        }
        if ($cycle = $request->get('cycle')) {
            $query->where('codcycle', $cycle);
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

    /* =============================================
       FORM (registro/edición masiva por olimpiada+carrera+ciclo)
    ============================================= */
    public function form(Request $request, $id = null)
    {
        $result = $id ? UniversityResult::with('person', 'career', 'cycle', 'olympic')->find($id) : null;

        $this->extend['view'] = 'form';

        return view('university_result.form', [
            'extend'  => $this->extend,
            'result'  => $result,
            'olympics' => Olympic::where('type', Olympic::TYPE_UNIVERSITY)
                ->whereHas('period', fn($q) => $q->where('is_active', true))
                ->orderByDesc('codolympic')
                ->get(),
            'careers' => Career::where('status', 'A')->orderBy('name_large')->get(),
            'cycles'  => Cycle::orderBy('order')->orderBy('name_large')->get(),
        ]);
    }

    /* =============================================
       STUDENTS/RESULTS EXISTENTES PARA UN CONTEXTO
       (olimpiada + carrera + ciclo) — para precargar el form
    ============================================= */
    public function byContext(Request $request)
    {
        $request->validate([
            'codolympic' => 'required|exists:olympics,codolympic',
            'codcareer'  => 'required|exists:career,codcareer',
            'codcycle'   => 'required|exists:cycle,codcycle',
        ]);

        $results = UniversityResult::with('person')
            ->where('codolympic', $request->codolympic)
            ->where('codcareer', $request->codcareer)
            ->where('codcycle', $request->codcycle)
            ->orderByDesc('score')
            ->get();

        return response()->json(['success' => true, 'data' => $results]);
    }

    /* =============================================
       STORE (guardado masivo, igual criterio que ResultController)
    ============================================= */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'codolympic'                  => 'required|exists:olympics,codolympic',
            'codcareer'                   => 'required|exists:career,codcareer',
            'codcycle'                    => 'required|exists:cycle,codcycle',
            'participants'                => 'required|array|min:1',
            'participants.*.dni'          => 'nullable|string|min:8|max:12',
            'participants.*.fullname'     => 'nullable|string',
            'participants.*.phone'        => 'nullable|string|max:20',
            'participants.*.email'        => 'nullable|email|max:250',
            'participants.*.score'        => 'nullable|numeric|min:0|max:200',
            'participants.*.type_scholarship' => 'nullable|in:SB,BC,BM',
            'participants.*.oe'           => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $olympic = Olympic::findOrFail($request->codolympic);
        if (!$olympic->isUniversity()) {
            return response()->json([
                'success' => false,
                'message' => 'Esta olimpiada no es de tipo universitaria.',
            ], 422);
        }

        $participants = collect($request->participants)
            ->filter(fn($p) => !empty($p['fullname']) && isset($p['score']) && $p['score'] !== '')
            ->values();

        if ($participants->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No hay participantes con datos completos.',
            ], 422);
        }

        $saved = $skipped = 0;

        DB::beginTransaction();
        try {
            foreach ($participants as $row) {
                $score       = $row['score'];
                $scholarship = $row['type_scholarship'] ?? 'SB';
                $dni         = trim($row['dni'] ?? '');

                // ── Modo edición directa (fila ya existente) ──
                $codResultFromForm = $row['coduniversity_result'] ?? null;
                if (!empty($codResultFromForm)) {
                    $existing = UniversityResult::withTrashed()->find($codResultFromForm);
                    if ($existing) {
                        $existing->restore();
                        $existing->update([
                            'codcareer'                    => $request->codcareer,
                            'codcycle'                     => $request->codcycle,
                            'score'                        => $score,
                            'type_scholarship'             => $scholarship,
                            'participated_school_olympic'  => (bool) ($row['oe'] ?? false),
                        ]);
                        $personUpdates = array_filter([
                            'phone' => $row['phone'] ?? null,
                            'email' => $row['email'] ?? null,
                        ]);
                        if (!empty($personUpdates)) {
                            $existing->person?->update($personUpdates);
                        }
                        $saved++;
                        continue;
                    }
                }

                // ── Resolver persona (existente por DNI, o crear nueva) ──
                $person = !empty($dni) ? Person::where('identify_number', $dni)->first() : null;

                if (!$person) {
                    $parts          = array_map('trim', explode(',', $row['fullname'] ?? ''));
                    $firstname      = ucfirst(strtolower($parts[0] ?? ''));
                    $lastnameFather = ucfirst(strtolower($parts[1] ?? ''));
                    $lastnameMom    = ucfirst(strtolower($parts[2] ?? ''));

                    if (empty($firstname)) {
                        $skipped++;
                        continue;
                    }

                    $person = Person::create([
                        'codtd_identify'  => 1,
                        'identify_number' => !empty($dni) ? $dni : $this->generateCtisIdentifier(),
                        'firstname'       => $firstname,
                        'lastname_father' => $lastnameFather,
                        'lastname_mom'    => $lastnameMom,
                        'phone'           => $row['phone'] ?? null,
                        'email'           => $row['email'] ?? null,
                    ]);
                } else {
                    $personUpdates = array_filter([
                        'phone' => $row['phone'] ?? null,
                        'email' => $row['email'] ?? null,
                    ]);
                    if (!empty($personUpdates)) {
                        $person->update($personUpdates);
                    }
                }

                // ── Resultado (uno por olimpiada+persona) ──
                $existing = UniversityResult::withTrashed()
                    ->where('codolympic', $request->codolympic)
                    ->where('codperson', $person->codperson)
                    ->first();

                if ($existing) {
                    $existing->restore();
                    $existing->update([
                        'codcareer'                    => $request->codcareer,
                        'codcycle'                     => $request->codcycle,
                        'score'                        => $score,
                        'type_scholarship'             => $scholarship,
                        'participated_school_olympic'  => (bool) ($row['oe'] ?? false),
                    ]);
                } else {
                    UniversityResult::create([
                        'codolympic'                   => $request->codolympic,
                        'codperson'                     => $person->codperson,
                        'codcareer'                    => $request->codcareer,
                        'codcycle'                     => $request->codcycle,
                        'score'                        => $score,
                        'type_scholarship'             => $scholarship,
                        'participated_school_olympic'  => (bool) ($row['oe'] ?? false),
                    ]);
                }

                $saved++;
            }

            $this->recalcPositions((int) $request->codolympic, (int) $request->codcareer, (int) $request->codcycle);

            DB::commit();

            return response()->json([
                'success'      => true,
                'message'      => "{$saved} resultado(s) guardados." . ($skipped ? " {$skipped} omitidos." : ''),
                'totalRecords' => UniversityResult::count(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error en store de resultados universitarios: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json(['success' => false, 'message' => 'Error al guardar los resultados.'], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $result = UniversityResult::findOrFail($id);
            $codolympic = $result->codolympic;
            $codcareer  = $result->codcareer;
            $codcycle   = $result->codcycle;

            $result->delete();

            if ($codolympic && $codcareer && $codcycle) {
                $this->recalcPositions((int) $codolympic, (int) $codcareer, (int) $codcycle);
            }

            return response()->json([
                'success'      => true,
                'message'      => 'Registro eliminado correctamente',
                'totalRecords' => UniversityResult::count(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar: ' . $e->getMessage(),
            ], 500);
        }
    }

    /* =============================================
       ENVIAR CORREO DE GANADOR (solo beca completa / media beca)
    ============================================= */
    public function sendEmail(int $id)
    {
        $result = UniversityResult::with('person', 'career', 'cycle', 'olympic')->find($id);

        if (!$result) {
            return response()->json(['success' => false, 'message' => 'Resultado no encontrado'], 404);
        }

        if (!in_array($result->type_scholarship, ['BC', 'BM'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Solo se puede enviar el correo a resultados con beca completa o media beca.',
            ], 422);
        }

        $email = $result->person?->email;

        if (empty($email)) {
            return response()->json([
                'success' => false,
                'message' => 'El estudiante no tiene un correo registrado.',
            ], 422);
        }

        try {
            Mail::to($email)->send(new UniversityResultWinnerMail($result));

            return response()->json([
                'success' => true,
                'message' => "Correo enviado a {$email}",
            ]);
        } catch (\Exception $e) {
            Log::error('[UNIVERSITY RESULT] Error enviando correo de ganador', [
                'coduniversity_result' => $id,
                'error'                => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo enviar el correo: ' . $e->getMessage(),
            ], 500);
        }
    }

    /* =============================================
       EXPORTAR
    ============================================= */
    public function exportExcel(Request $request)
    {
        $query = $this->filteredQuery($request);

        return Excel::download(
            new UniversityResultExport($query->get()),
            'resultados_universitarios_' . now()->format('Ymd_His') . '.xlsx'
        );
    }

    public function exportScholarshipsExcel(Request $request)
    {
        $query = $this->filteredQuery($request)
            ->whereIn('type_scholarship', ['BC', 'BM'])
            ->reorder()
            ->orderByDesc('created_at');

        return Excel::download(
            new UniversityResultScholarshipExport($query->get()),
            'ganadores_becas_universitarias_' . now()->format('Ymd_His') . '.xlsx'
        );
    }

    public function exportPdf(Request $request)
    {
        $results = $this->filteredQuery($request)->get();

        $olympic = $request->filled('olympic') ? Olympic::find($request->olympic) : null;
        $career  = $request->filled('career') ? Career::find($request->career) : null;
        $cycle   = $request->filled('cycle') ? Cycle::find($request->cycle) : null;

        $pdf = Pdf::loadView('university_result.result_export-pdf', [
            'results' => $results,
            'olympic' => $olympic,
            'career'  => $career,
            'cycle'   => $cycle,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('resultados_universitarios_' . now()->format('Ymd_His') . '.pdf');
    }

    private function filteredQuery(Request $request)
    {
        $query = UniversityResult::with(['person', 'career', 'cycle', 'olympic'])
            ->orderByDesc('score');

        if ($request->filled('olympic')) {
            $query->where('codolympic', $request->olympic);
        }
        if ($request->filled('career')) {
            $query->where('codcareer', $request->career);
        }
        if ($request->filled('cycle')) {
            $query->where('codcycle', $request->cycle);
        }

        return $query;
    }

    /* =============================================
       HELPERS
    ============================================= */
    private function recalcPositions(int $codolympic, int $codcareer, int $codcycle): void
    {
        $results = UniversityResult::where('codolympic', $codolympic)
            ->where('codcareer', $codcareer)
            ->where('codcycle', $codcycle)
            ->orderBy('score', 'DESC')
            // En empate de puntaje, prioriza beca completa > media beca > sin beca.
            ->orderByRaw("CASE type_scholarship WHEN 'BC' THEN 1 WHEN 'BM' THEN 2 ELSE 3 END")
            ->pluck('coduniversity_result');

        if ($results->isEmpty()) return;

        $cases    = '';
        $position = 1;

        foreach ($results as $coduniversityResult) {
            $cases .= "WHEN coduniversity_result = {$coduniversityResult} THEN {$position} ";
            $position++;
        }

        DB::statement("
            UPDATE system.university_results SET position = CASE {$cases} END
            WHERE coduniversity_result IN (" . $results->implode(',') . ")
        ");
    }

    private function generateCtisIdentifier(): string
    {
        return DB::transaction(function () {
            $last = Person::where('identify_number', 'LIKE', 'CTIS-%')
                ->lockForUpdate()
                ->orderByRaw("CAST(SUBSTRING(identify_number FROM 6) AS INTEGER) DESC")
                ->value('identify_number');

            $number = $last ? (int) substr($last, 5) : 0;
            return 'CTIS-' . str_pad($number + 1, 3, '0', STR_PAD_LEFT);
        });
    }
}
