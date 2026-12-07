<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\Section;
use App\Models\System\OlympicSchool;
use App\Models\System\Olympic;
use App\Models\System\Result;
use App\Models\System\School;
use App\Models\System\Student;
use App\Models\Person;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\ResultExport;
use App\Models\Audit\AuditLog;
use Illuminate\Support\Facades\Cache;
use Maatwebsite\Excel\Facades\Excel;

class ResultController extends Controller
{
    public ?array $extend = null;
    public ?string $keyword = null;
    protected int $perPage = 10;

    public function __construct()
    {
        $this->middleware('module.permission:listar')->only('index');
        $this->middleware('module.permission:editar')->only('form');
        $this->middleware('module.permission:crear')->only(['store']);
        $this->middleware('module.permission:eliminar')->only('destroy');

        $this->extend = [
            'title'       => 'Resultados',
            'title_form'  => 'resultados',
            'view'        => 'list',
            'controller'  => 'result',
            'totalRecord' => Result::count(),
        ];
        $this->keyword = null;
    }

    /* =============================================
       INDEX
    ============================================= */
    public function index()
    {
        // Olimpiadas con su periodo, para mostrar "Periodo - Olimpiada" en el filtro.
        // El periodo activo va primero, y dentro de cada periodo, la olimpiada más reciente.
        // Solo escolares: las universitarias tienen su propia pantalla de resultados.
        $olympics = Olympic::with('period')
            ->where('type', Olympic::TYPE_SCHOOL)
            ->orderBy('codperiod', 'DESC')
            ->orderBy('codolympic', 'DESC')
            ->get()
            ->sortByDesc(fn($o) => (int) (bool) $o->period?->is_active)
            ->values();

        // Olimpiada por defecto: la primera del periodo activo (si existe)
        $defaultOlympic = $olympics->first(fn($o) => (bool) $o->period?->is_active);

        $data = Result::with(
            'olympic_school.olympic',
            'olympic_school.school',
            'student.person',
            'grade',
            'section'
        )->orderBy('codresult', 'DESC')->limit($this->perPage)->get();

        return view('result.list', [
            'extend'          => $this->extend,
            'data'            => $data,
            'olympics'        => $olympics,
            'defaultOlympic'  => $defaultOlympic,
            'grades'          => Grade::orderBy('name_large')->get(),
            'sections'        => Section::orderBy('name_large')->get(),
        ]);
    }

    /* =============================================
       RECORDS
    ============================================= */
    public function records($from, $to, $keyword = null)
    {
        $query = Result::with(
            'olympic_school.olympic',
            'olympic_school.school',
            'student.person',
            'grade.level',
            'section'
        )->orderBy('position')->orderBy('score', 'DESC');

        $this->applyFilters($query, request()->only(['olympic', 'school', 'grade', 'section']), $keyword);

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
       FORM
    ============================================= */
    public function form(Request $request, $id = null)
    {
        $result = $id
            ? Result::with('student.person', 'olympic_school', 'grade', 'section')->find($id)
            : null;

        $this->extend['view'] = 'form';

        return view('result.form', [
            'extend'         => $this->extend,
            'result'         => $result,
            'OlympicSchools' => OlympicSchool::with('olympic', 'school')
                ->whereHas('olympic.period', fn($q) => $q->where('is_active', true))
                ->get(),
            'grades'   => Grade::orderBy('name_large')->get(),
            'sections' => Section::orderBy('name_large')->get(),
        ]);
    }

    /* =============================================
       STORE
    ============================================= */
    /*
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'codolympic_school'           => 'required|exists:olympic_school,codolympic_school',
            'codgrade'                    => 'required|exists:grade,codgrade',
            'codsection'                  => 'required|exists:section,codsection',
            'students'                    => 'required|array|min:1',
            'students.*.dni'              => 'nullable|string|size:8',
            'students.*.score'            => 'nullable|numeric|min:0|max:150',
            'students.*.type_scholarship' => 'nullable|in:SB,BC,BM',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $students = collect($request->students)
            ->filter(
                fn($s) => (!empty($s['dni']) || !empty($s['fullname']))
                    && isset($s['score']) && $s['score'] !== ''
            )->values();

        if ($students->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No hay estudiantes con datos completos.'
            ], 422);
        }

        $olympicSchool = OlympicSchool::findOrFail($request->codolympic_school);
        $apiConsulta   = new \App\Actions\ConsultaLCS;
        $saved = $skipped = 0;
        $errors = [];

        // ✅ PASO 1: Resolver personas via RENIEC ANTES de abrir la transacción
        $resolvedPersons = [];

        foreach ($students as $index => $studentData) {
            $dni = trim($studentData['dni'] ?? '');

            if (empty($dni)) {
                $resolvedPersons[$index] = null; // se crea sin DNI adentro
                continue;
            }

            $person = Person::where('identify_number', $dni)->first();

            if (!$person) {
                $reniec = $apiConsulta->consultaDni($dni);

                if (!$reniec) {
                    $errors[] = "DNI {$dni}: no se encontró en RENIEC, se omitió.";
                    $resolvedPersons[$index] = 'skip';
                    $skipped++;
                    continue;
                }

                $resolvedPersons[$index] = ['create' => $reniec, 'dni' => $dni];
            } else {
                $resolvedPersons[$index] = ['existing' => $person];
            }
        }

        // ✅ PASO 2: Persistir en base de datos con transacción corta
        DB::beginTransaction();
        try {
            foreach ($students as $index => $studentData) {
                $resolution  = $resolvedPersons[$index] ?? null;
                $score       = $studentData['score'];
                $scholarship = $studentData['type_scholarship'] ?? 'SB';
                $dni         = trim($studentData['dni'] ?? '');

                // Saltar los que fallaron en RENIEC
                if ($resolution === 'skip') continue;

                $codstudentFromForm = $studentData['codstudent'] ?? null;

                // ── Modo edición directa ──────────────────────────────────────────
                if (!empty($codstudentFromForm)) {
                    $student = Student::find($codstudentFromForm);
                    if ($student) {
                        if (!empty($studentData['phone'])) {
                            $student->person->update(['phone' => $studentData['phone']]);
                        }
                        $codresult = $studentData['codresult'] ?? $request->input('codresult');
                        $existing  = Result::withTrashed()->find($codresult);
                        if ($existing) {
                            $existing->restore();
                            $existing->update([
                                'codgrade'         => $request->codgrade,
                                'codsection'       => $request->codsection,
                                'score'            => $score,
                                'type_scholarship' => $scholarship,
                            ]);
                            $saved++;
                            continue;
                        }
                    }
                }

                // ── Resolver persona ──────────────────────────────────────────────
                $person = null;

                if (!empty($dni)) {
                    if (isset($resolution['existing'])) {
                        $person = $resolution['existing'];
                    } elseif (isset($resolution['create'])) {
                        $reniec = $resolution['create'];
                        $person = Person::create([
                            'codtd_identify'  => 1,
                            'identify_number' => $reniec['dni'] ?? $dni,
                            'firstname'       => $reniec['firstname'],
                            'lastname_father' => $reniec['lastname_father'],
                            'lastname_mom'    => $reniec['lastname_mom'],
                            'address'         => $reniec['address']   ?? null,
                            'birthday'        => $reniec['birthdate'] ?? null,
                            'codgender'       => $reniec['gender']    ?? null,
                            'phone'           => $studentData['phone'] ?? null,
                        ]);
                    }
                } else {
                    // Sin DNI — crear con CTIS
                    $parts          = array_map('trim', explode(',', $studentData['fullname'] ?? ''));
                    $firstname      = ucfirst(strtolower($parts[0] ?? ''));
                    $lastnameFather = ucfirst(strtolower($parts[1] ?? ''));
                    $lastnameMom    = ucfirst(strtolower($parts[2] ?? ''));

                    $person = Person::create([
                        'codtd_identify'  => 1,
                        'identify_number' => $this->generateCtisIdentifier(),
                        'firstname'       => $firstname,
                        'lastname_father' => $lastnameFather,
                        'lastname_mom'    => $lastnameMom,
                        'phone'           => $studentData['phone'] ?? null,
                    ]);
                }

                if (!$person) {
                    $skipped++;
                    continue;
                }

                if (!empty($studentData['phone'])) {
                    $person->update(['phone' => $studentData['phone']]);
                }

                // ── Student ───────────────────────────────────────────────────────
                $student = Student::firstOrCreate(
                    ['codperson' => $person->codperson, 'codschool' => $olympicSchool->codschool],
                    ['codschool' => $olympicSchool->codschool]
                );

                // ── Result ────────────────────────────────────────────────────────
                $existing = Result::withTrashed()
                    ->where('codolympic_school', $request->codolympic_school)
                    ->where('codstudent', $student->codstudent)
                    ->first();

                if ($existing) {
                    $existing->restore();
                    $existing->update([
                        'codgrade'         => $request->codgrade,
                        'codsection'       => $request->codsection,
                        'score'            => $score,
                        'type_scholarship' => $scholarship,
                    ]);
                } else {
                    Result::create([
                        'codolympic_school' => $request->codolympic_school,
                        'codstudent'        => $student->codstudent,
                        'codgrade'          => $request->codgrade,
                        'codsection'        => $request->codsection,
                        'score'             => $score,
                        'type_scholarship'  => $scholarship,
                    ]);
                }

                $saved++;
            }

            $this->recalcPositions($request->codolympic_school);

            DB::commit();

            return response()->json([
                'success'      => true,
                'message'      => "{$saved} resultado(s) guardados." . ($skipped ? " {$skipped} omitidos." : ''),
                'errors'       => $errors,
                'totalRecords' => Result::count(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error en store de resultados: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json(['success' => false, 'message' => 'Error al guardar los resultados.'], 500);
        }
    }*/

    private function resolvePersonFromReniec(string $dni, object $apiConsulta, int $attempt = 1): ?array
    {
        // ✅ Cache de 24 horas por DNI — evita re-consultar el mismo
        $cacheKey = "reniec_dni_{$dni}";

        if (Cache::has($cacheKey)) {
            Log::info("[RENIEC] Cache HIT para DNI: {$dni}");
            return Cache::get($cacheKey);
        }

        $maxAttempts  = 4;
        $baseDelayMs  = 400; // ms entre intentos (se duplica cada vez)

        for ($i = 1; $i <= $maxAttempts; $i++) {
            try {
                Log::info("[RENIEC] Intento {$i}/{$maxAttempts} para DNI: {$dni}");

                $result = $apiConsulta->consultaDni($dni);

                if ($result) {
                    // Guardar en cache 24h
                    Cache::put($cacheKey, $result, now()->addHours(24));
                    Log::info("[RENIEC] ✅ Éxito en intento {$i} para DNI: {$dni}");
                    return $result;
                }

                Log::warning("[RENIEC] Respuesta vacía en intento {$i} para DNI: {$dni}");
            } catch (\Exception $e) {
                Log::warning("[RENIEC] ❌ Error en intento {$i} para DNI: {$dni} — {$e->getMessage()}");
            }

            // Backoff exponencial: 400ms, 800ms, 1600ms
            if ($i < $maxAttempts) {
                $sleepMs = $baseDelayMs * (2 ** ($i - 1));
                Log::info("[RENIEC] Esperando {$sleepMs}ms antes del intento " . ($i + 1));
                usleep($sleepMs * 1000);
            }
        }

        Log::error("[RENIEC] 🚨 Falló definitivamente para DNI: {$dni} tras {$maxAttempts} intentos");
        return null;
    }
    /*
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'codolympic_school'           => 'required|exists:olympic_school,codolympic_school',
            'codgrade'                    => 'required|exists:grade,codgrade',
            'codsection'                  => 'required|exists:section,codsection',
            'students'                    => 'required|array|min:1',
            'students.*.dni'              => 'nullable|string|size:8',
            'students.*.score'            => 'nullable|numeric|min:0|max:150',
            'students.*.type_scholarship' => 'nullable|in:SB,BC,BM',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        // Filtrar solo estudiantes con datos completos
        $students = collect($request->students)
            ->filter(
                fn($s) => (!empty($s['dni']) || !empty($s['fullname']))
                    && isset($s['score']) && $s['score'] !== ''
            )->values();

        if ($students->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No hay estudiantes con datos completos.'
            ], 422);
        }

        $olympicSchool = OlympicSchool::findOrFail($request->codolympic_school);
        $apiConsulta   = new \App\Actions\ConsultaLCS;
        $saved = $skipped = 0;
        $errors = [];

        // =========================================================
        // PASO 1: Pre-resolver TODOS los DNIs FUERA de la transacción
        // Con cache + retry + delay entre consultas externas
        // =========================================================
        $resolvedPersons = [];

        // Separar los DNIs únicos que necesitan consulta externa
        $dnisToQuery = $students
            ->filter(fn($s) => !empty(trim($s['dni'] ?? '')))
            ->map(fn($s) => trim($s['dni']))
            ->unique()
            ->values();

        Log::info("[STORE] Total alumnos: {$students->count()} | DNIs únicos a consultar: {$dnisToQuery->count()}");

        // Pre-cargar los que ya existen en BD (evita golpear RENIEC innecesariamente)
        $existingPersons = Person::whereIn('identify_number', $dnisToQuery->toArray())
            ->get()
            ->keyBy('identify_number');

        Log::info("[STORE] Personas ya en BD: {$existingPersons->count()}");

        // Consultar RENIEC solo para los que NO están en BD
        $reniecCache = []; // dni => resultado RENIEC o null

        foreach ($dnisToQuery as $position => $dni) {
            if ($existingPersons->has($dni)) {
                // Ya existe en BD, no necesita RENIEC
                Log::info("[STORE] DNI {$dni} ya existe en BD, saltando RENIEC");
                continue;
            }

            // Delay entre consultas a RENIEC para no saturar
            // Solo si no es el primero y el anterior tampoco estaba en BD
            if ($position > 0) {
                usleep(300000); // 300ms entre cada llamada a RENIEC
            }

            $reniecResult = $this->resolvePersonFromReniec($dni, $apiConsulta);

            if ($reniecResult) {
                $reniecCache[$dni] = $reniecResult;
            } else {
                $reniecCache[$dni] = null; // Marcar como fallido
                $errors[] = "DNI {$dni}: no se pudo consultar RENIEC tras 4 intentos, se omitirá.";
                Log::error("[STORE] DNI {$dni} omitido por fallo RENIEC");
            }
        }

        // Construir resolvedPersons por índice de alumno
        foreach ($students as $index => $studentData) {
            $dni = trim($studentData['dni'] ?? '');

            if (empty($dni)) {
                $resolvedPersons[$index] = ['type' => 'no_dni'];
                continue;
            }

            if ($existingPersons->has($dni)) {
                $resolvedPersons[$index] = [
                    'type'   => 'existing',
                    'person' => $existingPersons->get($dni),
                ];
                continue;
            }

            if (isset($reniecCache[$dni]) && $reniecCache[$dni] !== null) {
                $resolvedPersons[$index] = [
                    'type'   => 'create',
                    'reniec' => $reniecCache[$dni],
                    'dni'    => $dni,
                ];
                continue;
            }

            // RENIEC falló: skip
            $resolvedPersons[$index] = ['type' => 'skip'];
        }

        // =========================================================
        // PASO 2: Persistir en BD con transacción corta y segura
        // =========================================================
        DB::beginTransaction();

        try {
            foreach ($students as $index => $studentData) {
                $resolution  = $resolvedPersons[$index] ?? ['type' => 'skip'];
                $score       = $studentData['score'];
                $scholarship = $studentData['type_scholarship'] ?? 'SB';
                $dni         = trim($studentData['dni'] ?? '');

                if ($resolution['type'] === 'skip') {
                    $skipped++;
                    continue;
                }

                // ── Modo edición directa ──────────────────────────────────
                $codstudentFromForm = $studentData['codstudent'] ?? null;

                if (!empty($codstudentFromForm)) {
                    $student = Student::find($codstudentFromForm);

                    if ($student) {
                        if (!empty($studentData['phone'])) {
                            $student->person->update(['phone' => $studentData['phone']]);
                        }

                        $codresult = $studentData['codresult'] ?? $request->input('codresult');
                        $existing  = Result::withTrashed()->find($codresult);

                        if ($existing) {
                            $existing->restore();
                            $existing->update([
                                'codgrade'         => $request->codgrade,
                                'codsection'       => $request->codsection,
                                'score'            => $score,
                                'type_scholarship' => $scholarship,
                            ]);
                            $saved++;
                            continue;
                        }
                    }
                }

                // ── Resolver / crear persona ──────────────────────────────
                $person = null;

                switch ($resolution['type']) {
                    case 'existing':
                        $person = $resolution['person'];
                        break;

                    case 'create':
                        $reniec = $resolution['reniec'];
                        $person = Person::create([
                            'codtd_identify'  => 1,
                            'identify_number' => $reniec['dni'] ?? $dni,
                            'firstname'       => $reniec['firstname'],
                            'lastname_father' => $reniec['lastname_father'],
                            'lastname_mom'    => $reniec['lastname_mom'],
                            'address'         => $reniec['address']   ?? null,
                            'birthday'        => $reniec['birthdate'] ?? null,
                            'codgender'       => $reniec['gender']    ?? null,
                            'phone'           => $studentData['phone'] ?? null,
                        ]);
                        break;

                    case 'no_dni':
                        $parts          = array_map('trim', explode(',', $studentData['fullname'] ?? ''));
                        $firstname      = ucfirst(strtolower($parts[0] ?? ''));
                        $lastnameFather = ucfirst(strtolower($parts[1] ?? ''));
                        $lastnameMom    = ucfirst(strtolower($parts[2] ?? ''));

                        $person = Person::create([
                            'codtd_identify'  => 1,
                            'identify_number' => $this->generateCtisIdentifier(),
                            'firstname'       => $firstname,
                            'lastname_father' => $lastnameFather,
                            'lastname_mom'    => $lastnameMom,
                            'phone'           => $studentData['phone'] ?? null,
                        ]);
                        break;
                }

                if (!$person) {
                    $skipped++;
                    continue;
                }

                // Actualizar teléfono si se proporcionó
                if (!empty($studentData['phone'])) {
                    $person->update(['phone' => $studentData['phone']]);
                }

                // ── Student ───────────────────────────────────────────────
                $student = Student::firstOrCreate(
                    ['codperson' => $person->codperson, 'codschool' => $olympicSchool->codschool],
                    ['codschool' => $olympicSchool->codschool]
                );

                // ── Result ────────────────────────────────────────────────
                $existing = Result::withTrashed()
                    ->where('codolympic_school', $request->codolympic_school)
                    ->where('codstudent', $student->codstudent)
                    ->first();

                if ($existing) {
                    $existing->restore();
                    $existing->update([
                        'codgrade'         => $request->codgrade,
                        'codsection'       => $request->codsection,
                        'score'            => $score,
                        'type_scholarship' => $scholarship,
                    ]);
                } else {
                    Result::create([
                        'codolympic_school' => $request->codolympic_school,
                        'codstudent'        => $student->codstudent,
                        'codgrade'          => $request->codgrade,
                        'codsection'        => $request->codsection,
                        'score'             => $score,
                        'type_scholarship'  => $scholarship,
                    ]);
                }

                $saved++;
            }

            $this->recalcPositions($request->codolympic_school);

            DB::commit();

            Log::info("[STORE] ✅ Completado: {$saved} guardados, {$skipped} omitidos.");

            return response()->json([
                'success'      => true,
                'message'      => "{$saved} resultado(s) guardados." . ($skipped ? " {$skipped} omitidos." : ''),
                'errors'       => $errors,
                'totalRecords' => Result::count(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('[STORE] Error en transacción: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error al guardar los resultados.',
            ], 500);
        }
    }
        */

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'codolympic_school'           => 'required|exists:olympic_school,codolympic_school',
            'codgrade'                    => 'required|exists:grade,codgrade',
            'codsection'                  => 'required|exists:section,codsection',
            'students'                    => 'required|array|min:1',
            'students.*.dni'              => 'nullable|string|min:8|max:12',
            'students.*.score'            => 'nullable|numeric|min:0|max:150',
            'students.*.type_scholarship' => 'nullable|in:SB,BC,BM',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        // Filtrar solo estudiantes con datos completos
        $students = collect($request->students)
            ->filter(
                fn($s) => !empty($s['fullname'])
                    && isset($s['score']) && $s['score'] !== ''
            )->values();

        if ($students->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No hay estudiantes con datos completos.'
            ], 422);
        }

        $olympicSchool = OlympicSchool::findOrFail($request->codolympic_school);
        $saved = $skipped = 0;
        $errors = [];

        DB::beginTransaction();

        try {
            foreach ($students as $index => $studentData) {
                $score       = $studentData['score'];
                $scholarship = $studentData['type_scholarship'] ?? 'SB';

                // ── Modo edición directa ──────────────────────────────────
                $codstudentFromForm = $studentData['codstudent'] ?? null;

                if (!empty($codstudentFromForm)) {
                    $student = Student::find($codstudentFromForm);

                    if ($student) {
                        if (!empty($studentData['phone'])) {
                            $student->person->update(['phone' => $studentData['phone']]);
                        }

                        $codresult = $studentData['codresult'] ?? $request->input('codresult');
                        $existing  = Result::withTrashed()->find($codresult);

                        if ($existing) {
                            $existing->restore();
                            $existing->update([
                                'codgrade'         => $request->codgrade,
                                'codsection'       => $request->codsection,
                                'score'            => $score,
                                'type_scholarship' => $scholarship,
                            ]);
                            $saved++;
                            continue;
                        }
                    }
                }

                // ── Crear persona desde fullname separado por comas ───────
                $parts          = array_map('trim', explode(',', $studentData['fullname'] ?? ''));
                $firstname      = ucfirst(strtolower($parts[0] ?? ''));
                $lastnameFather = ucfirst(strtolower($parts[1] ?? ''));
                $lastnameMom    = ucfirst(strtolower($parts[2] ?? ''));

                if (empty($firstname)) {
                    $skipped++;
                    continue;
                }

                $dni = trim($studentData['dni'] ?? '');

                // Si el DNI ya está registrado se reutiliza la persona (evita duplicados)
                $person = !empty($dni) ? Person::where('identify_number', $dni)->first() : null;

                $person ??= Person::create([
                    'codtd_identify'  => 1,
                    'identify_number' => !empty($dni) ? $dni : $this->generateCtisIdentifier(),
                    'firstname'       => $firstname,
                    'lastname_father' => $lastnameFather,
                    'lastname_mom'    => $lastnameMom,
                    'phone'           => $studentData['phone'] ?? null,
                ]);

                // ── Auditoría: persona creada (solo si es nueva) ───────────
                if ($person->wasRecentlyCreated) {
                    AuditLog::record('CREATE', [
                        'entity_type' => 'Person',
                        'entity_id'   => $person->codperson,
                        'new_values'  => $person->toArray(),
                        'description' => "Persona creada durante registro de resultados.",
                    ]);
                }

                // Actualizar teléfono si se proporcionó
                if (!empty($studentData['phone'])) {
                    $person->update(['phone' => $studentData['phone']]);
                }

                // ── Student ───────────────────────────────────────────────
                $student = Student::firstOrCreate(
                    ['codperson' => $person->codperson, 'codschool' => $olympicSchool->codschool],
                    ['codschool' => $olympicSchool->codschool]
                );

                // ── Result ────────────────────────────────────────────────
                $existing = Result::withTrashed()
                    ->where('codolympic_school', $request->codolympic_school)
                    ->where('codstudent', $student->codstudent)
                    ->first();

                if ($existing) {
                    $oldValues = $existing->toArray();

                    $existing->restore();
                    $existing->update([
                        'codgrade'         => $request->codgrade,
                        'codsection'       => $request->codsection,
                        'score'            => $score,
                        'type_scholarship' => $scholarship,
                    ]);

                    // ── Auditoría: resultado restaurado y actualizado ──────
                    AuditLog::record('RESTORE', [
                        'entity_type' => 'Result',
                        'entity_id'   => $existing->codresult,
                        'old_values'  => $oldValues,
                        'new_values'  => $existing->fresh()->toArray(),
                        'description' => "Resultado restaurado y actualizado (DNI Estudiante: {$student->person->identify_number}).",
                    ]);
                } else {
                    $result = Result::create([
                        'codolympic_school' => $request->codolympic_school,
                        'codstudent'        => $student->codstudent,
                        'codgrade'          => $request->codgrade,
                        'codsection'        => $request->codsection,
                        'score'             => $score,
                        'type_scholarship'  => $scholarship,
                    ]);


                    // ── Auditoría: resultado creado ────────────────────────
                    AuditLog::record('CREATE', [
                        'entity_type' => 'Result',
                        'entity_id'   => $result->codresult,
                        'new_values'  => $result->toArray(),
                        'description' => "Nuevo resultado registrado (DNI Estudiante: {$student->person->identify_number}).",
                    ]);
                }

                $saved++;
            }

            $this->recalcPositions($request->codolympic_school);

            DB::commit();

            Log::info("[STORE] ✅ Completado: {$saved} guardados, {$skipped} omitidos.");

            return response()->json([
                'success'      => true,
                'message'      => "{$saved} resultado(s) guardados." . ($skipped ? " {$skipped} omitidos." : ''),
                'errors'       => $errors,
                'totalRecords' => Result::count(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('[STORE] Error en transacción: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error al guardar los resultados.',
            ], 500);
        }
    }

    /* =============================================
       RECALCULAR POSICIONES — 1 sola query
    ============================================= */
    private function recalcPositions(int $codolympic_school): void
    {
        // Una sola query con CASE WHEN en vez de N updates
        $results = Result::where('codolympic_school', $codolympic_school)
            ->orderBy('score', 'DESC')
            ->pluck('codresult');

        if ($results->isEmpty()) return;

        $cases    = '';
        $ids      = [];
        $position = 1;

        foreach ($results as $codresult) {
            $cases .= "WHEN codresult = {$codresult} THEN {$position} ";
            $ids[]  = $codresult;
            $position++;
        }

        DB::statement("
            UPDATE results SET position = CASE {$cases} END
            WHERE codresult IN (" . implode(',', $ids) . ")
        ");
    }

    /* =============================================
       GENERAR CTIS — con lock para evitar duplicados
    ============================================= */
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

    /* =============================================
       FILTROS REUTILIZABLES
    ============================================= */
    private function applyFilters($query, array $filters, ?string $keyword = null): void
    {
        if (!empty($filters['olympic']) && $filters['olympic'] !== 'null') {
            $query->whereHas('olympic_school', fn($q) => $q->where('codolympic', $filters['olympic']));
        }
        if (!empty($filters['school']) && $filters['school'] !== 'null') {
            $query->whereHas('olympic_school', fn($q) => $q->where('codschool', $filters['school']));
        }
        if (!empty($filters['grade']) && $filters['grade'] !== 'null') {
            $query->where('codgrade', $filters['grade']);
        }
        if (!empty($filters['section']) && $filters['section'] !== 'null') {
            $query->where('codsection', $filters['section']);
        }
        if (!empty($keyword) && $keyword !== 'null') {
            $query->whereHas(
                'student.person',
                fn($p) =>
                $p->where('firstname',       'ILIKE', "%{$keyword}%")
                    ->orWhere('lastname_father', 'ILIKE', "%{$keyword}%")
                    ->orWhere('identify_number', 'ILIKE', "%{$keyword}%")
            );
        }
    }

    /* =============================================
       DESTROY
    ============================================= */
    public function destroy($id)
    {
        try {
            Result::findOrFail($id)->delete();
            return response()->json([
                'success'      => true,
                'message'      => 'Registro eliminado correctamente',
                'totalRecords' => Result::count(),
            ]);
        } catch (\Exception $e) {
            Log::error('Error eliminando resultado: ' . $e->getMessage(), ['id' => $id]);
            return response()->json(['success' => false, 'message' => 'No se pudo eliminar el registro.'], 500);
        }
    }

    /* =============================================
       EXPORT EXCEL
    ============================================= */
    public function exportExcel(Request $request)
    {
        return Excel::download(
            new ResultExport(
                $request->query('olympic'),
                $request->query('school'),
                $request->query('grade'),
                $request->query('section'),
                $request->query('keyword')
            ),
            'resultados_' . now()->format('Ymd_His') . '.xlsx'
        );
    }

    /* =============================================
       EXPORT PDF
    ============================================= */
    public function exportPdf(Request $request)
    {
        $olympicId = $request->query('olympic');
        $schoolId  = $request->query('school');
        $gradeId   = $request->query('grade');
        $sectionId = $request->query('section');
        $keyword   = $request->query('keyword');

        $query = Result::with(
            'olympic_school.olympic',
            'olympic_school.school',
            'student.person',
            'grade',
            'section'
        )->orderBy('position')->orderBy('score', 'DESC');

        if (!empty($olympicId)) {
            $query->whereHas('olympic_school', fn($q) => $q->where('codolympic', $olympicId));
        }
        if (!empty($schoolId)) {
            $query->whereHas('olympic_school', fn($q) => $q->where('codschool', $schoolId));
        }
        if (!empty($gradeId))   $query->where('codgrade',   $gradeId);
        if (!empty($sectionId)) $query->where('codsection', $sectionId);
        if (!empty($keyword)) {
            $query->whereHas(
                'student.person',
                fn($p) =>
                $p->where('firstname',       'ILIKE', "%{$keyword}%")
                    ->orWhere('lastname_father', 'ILIKE', "%{$keyword}%")
                    ->orWhere('identify_number', 'ILIKE', "%{$keyword}%")
            );
        }

        $data        = $query->get();
        $olympicInfo = !empty($olympicId) ? Olympic::find($olympicId) : null;
        $schoolInfo  = !empty($schoolId)  ? School::find($schoolId)   : null;
        $gradeInfo   = !empty($gradeId)   ? Grade::find($gradeId)     : null;
        $sectionInfo = !empty($sectionId) ? Section::find($sectionId) : null;

        // Logos
        $logoPath   = public_path('img/logo_cti.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;

        $logoPathSchool   = public_path('img/logo_unsm.png');
        $logoSchoolBase64 = file_exists($logoPathSchool)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPathSchool)) : null;

        // QR hacia el portal de resultados en línea, editable por .env
        $resultsWebUrl = env('RESULTS_WEB_URL', 'https://resultados.ctiunsm.com/');
        $resultsQrCode = new \Endroid\QrCode\QrCode(
            data: $resultsWebUrl,
            encoding: new \Endroid\QrCode\Encoding\Encoding('UTF-8'),
            errorCorrectionLevel: \Endroid\QrCode\ErrorCorrectionLevel::High,
            size: 220,
            margin: 6,
        );
        $resultsQrDataUri = (new \Endroid\QrCode\Writer\PngWriter())->write($resultsQrCode)->getDataUri();

        $pdf = Pdf::loadView('result.result_export-pdf', compact(
            'data',
            'olympicInfo',
            'schoolInfo',
            'gradeInfo',
            'sectionInfo',
            'logoBase64',
            'logoSchoolBase64',
            'resultsQrDataUri',
            'resultsWebUrl'
        ))->setPaper('a4', 'portrait');

        // Construir nombre descriptivo del archivo
        $nameParts = ['RESULTADOS'];

        if (!empty($olympicId) && $olympicInfo) {
            $nameParts[] = str($olympicInfo->name)->slug('_')->upper();
        }
        if (!empty($schoolId) && $schoolInfo) {
            $nameParts[] = str($schoolInfo->name)->slug('_')->upper();
        }
        if (!empty($gradeId) && $gradeInfo) {
            $nameParts[] = str($gradeInfo->name_large)->slug('_')->upper();
        }
        if (!empty($sectionId) && $sectionInfo) {
            $nameParts[] = 'SEC_' . strtoupper($sectionInfo->name_large);
        }

        $filename = implode('_', $nameParts) . '_' . now()->format('Ymd_His') . '.pdf';

        return $pdf->download($filename);
    }

    /* =============================================
   BULK — Cargar registros por bloque
============================================= */
    public function bulk(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'codolympic_school' => 'required|exists:olympic_school,codolympic_school',
            'codgrade'          => 'required|exists:grade,codgrade',
            'codsection'        => 'required|exists:section,codsection',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $data = Result::with('student.person')
            ->where('codolympic_school', $request->codolympic_school)
            ->where('codgrade',          $request->codgrade)
            ->where('codsection',        $request->codsection)
            ->orderBy('position')
            ->orderBy('score', 'DESC')
            ->get()
            ->map(fn($r) => [
                'codresult'        => $r->codresult,
                'codstudent'       => $r->codstudent,
                'score'            => $r->score,
                'type_scholarship' => $r->type_scholarship ?? 'SB',
                'student' => [
                    'person' => [
                        'identify_number' => $r->student?->person?->identify_number,
                        'firstname'       => $r->student?->person?->firstname,
                        'lastname_father' => $r->student?->person?->lastname_father,
                        'lastname_mom'    => $r->student?->person?->lastname_mom,
                        'phone'           => $r->student?->person?->phone,
                    ],
                ],
            ]);

        return response()->json([
            'success' => true,
            'data'    => $data,
            'total'   => $data->count(),
        ]);
    }

    /* =============================================
       EXTERNAL STUDENTS — trae el listado de estudiantes
       desde el sistema de asistencia propio del colegio
       (usa School.web_api como URL base de su API)
    ============================================= */
    /*
    public function externalStudents(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'codolympic_school' => 'required|exists:olympic_school,codolympic_school',
            'codgrade'          => 'required|exists:grade,codgrade',
            'codsection'        => 'required|exists:section,codsection',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $olympicSchool = OlympicSchool::with('school')->findOrFail($request->codolympic_school);
        $school        = $olympicSchool->school;

        if (!$school || empty($school->web_api)) {
            return response()->json([
                'success' => false,
                'message' => 'Este colegio no tiene configurada la URL de su sistema de asistencia (web_api).',
            ], 422);
        }

        $grade   = Grade::with('level')->findOrFail($request->codgrade);
        $section = Section::findOrFail($request->codsection);

        $baseUrl = rtrim($school->web_api, '/');
        if (!str_starts_with($baseUrl, 'http://') && !str_starts_with($baseUrl, 'https://')) {
            $baseUrl = 'https://' . $baseUrl;
        }

        $endpoint = $baseUrl . '/data/student';

        try {
            $response = Http::timeout(15)
                ->retry(1, 400)
                ->get($endpoint, [
                    'level'   => $grade->level->name_large ?? null,
                    'grade'   => $grade->name_large,
                    'section' => $section->name_large,
                ]);

            Log::info('[EXTERNAL STUDENTS] Consulta a endpoint externo', [
                'endpoint' => $endpoint,
                'level'   => $grade->level->name_large ?? null,
                'grade'   => $grade->name_large,
                'section' => $section->name_large,
            ]);
        } catch (\Throwable $e) {
            Log::error('[EXTERNAL STUDENTS] Error de conexión: ' . $e->getMessage(), [
                'endpoint' => $endpoint,
            ]);
            return response()->json([
                'success' => false,
                'message' => 'No se pudo conectar con el sistema del colegio.',
            ], 502);
        }

        if (!$response->successful()) {
            Log::warning('[EXTERNAL STUDENTS] Respuesta no exitosa', [
                'endpoint' => $endpoint,
                'status'   => $response->status(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'El sistema del colegio respondió con un error (HTTP ' . $response->status() . ').',
            ], 502);
        }

        $json = $response->json();
        $rows = $json['data'] ?? $json;

        if (!is_array($rows)) {
            return response()->json([
                'success' => false,
                'message' => 'Respuesta inesperada del sistema del colegio.',
            ], 502);
        }

        // Normaliza distintas convenciones de llaves que pueda devolver la API remota
        $students = collect($rows)->map(fn($s) => [
            'dni'             => $s['dni'] ?? $s['identify_number'] ?? '',
            'firstname'       => $s['firstname'] ?? $s['nombres'] ?? '',
            'lastname_father' => $s['lastname_father'] ?? $s['apellido_paterno'] ?? '',
            'lastname_mom'    => $s['lastname_mom'] ?? $s['apellido_materno'] ?? '',
            'phone'           => $s['phone'] ?? $s['celular'] ?? '',
        ])->filter(fn($s) => !empty($s['dni']) || !empty($s['firstname']))->values();

        return response()->json([
            'success' => true,
            'data'    => $students,
            'total'   => $students->count(),
        ]);
    }
        */

    public function externalStudents(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'codolympic_school' => 'required|exists:olympic_school,codolympic_school',
            'codgrade'          => 'required|exists:grade,codgrade',
            'codsection'        => 'required|exists:section,codsection',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

        $olympicSchool = OlympicSchool::with('school')->findOrFail($request->codolympic_school);
        $school = $olympicSchool->school;

        if (!$school || empty($school->web_api)) {
            return response()->json([
                'success' => false,
                'message' => 'El colegio no tiene configurada la URL de su sistema de asistencia.',
            ], 422);
        }

        $grade = Grade::with('level')->findOrFail($request->codgrade);
        $section = Section::findOrFail($request->codsection);

        $baseUrl = rtrim($school->web_api, '/');

        if (!str_starts_with($baseUrl, 'http://') && !str_starts_with($baseUrl, 'https://')) {
            $baseUrl = 'https://' . $baseUrl;
        }

        // Cambia la ruta si tu API utiliza otra
        $endpoint = $baseUrl . '/data/students';

        $params = [
            'level'   => $grade->level->name_large,
            'grade'   => $grade->name_large,
            'section' => $section->name_large,
        ];

        Log::info('[EXTERNAL STUDENTS] Consulta a endpoint externo', [
            'endpoint' => $endpoint,
            'params'   => $params,
        ]);

        try {

            $response = Http::timeout(15)
                ->retry(1, 400)
                ->acceptJson()
                ->get($endpoint, $params);
        } catch (\Throwable $e) {

            Log::error('[EXTERNAL STUDENTS] Error de conexión', [
                'endpoint' => $endpoint,
                'error'    => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No fue posible conectar con el sistema del colegio.',
            ], 502);
        }

        if (!$response->successful()) {

            Log::warning('[EXTERNAL STUDENTS] Respuesta no exitosa', [
                'endpoint' => $endpoint,
                'status'   => $response->status(),
                'body'     => $response->body(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'El sistema del colegio respondió con el código HTTP ' . $response->status() . '.',
            ], 502);
        }

        $json = $response->json();

        $rows = data_get($json, 'data', []);

        if (!is_array($rows)) {
            return response()->json([
                'success' => false,
                'message' => 'El sistema del colegio devolvió un formato de respuesta inválido.',
            ], 502);
        }

        $students = collect($rows)
            ->map(function ($student) {

                return [
                    'dni'              => $student['dni'] ?? '',
                    'firstname'        => $student['firstname'] ?? '',
                    'lastname_father'  => $student['lastname_father'] ?? '',
                    'lastname_mom'     => $student['lastname_mom'] ?? '',
                    'phone'            => $student['phone'] ?? '',
                ];
            })
            ->filter(function ($student) {
                return !empty($student['dni']);
            })
            ->values();

        return response()->json([
            'success' => true,
            'total'   => $students->count(),
            'data'    => $students,
        ]);
    }
}
