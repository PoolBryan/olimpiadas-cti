<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\Section;
use App\Models\Level;
use App\Models\System\Olympic;
use App\Models\System\OlympicSchool;
use App\Models\System\Period;
use App\Models\System\Result;
use App\Models\System\School;
use Illuminate\Http\Request;

class ResultPublicController extends Controller
{
    /* =============================================
       HELPER PRIVADO — Olimpiada del período activo
       Se reutiliza en home, schools y results del slug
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

    /* =============================================
       GET /api/public/home
       Página principal: olimpiada activa + colegios participantes
    ============================================= */

    /**
     * @OA\Get(
     *     path="/public/home",
     *     operationId="getHome",
     *     tags={"Web"},
     *     summary="Datos para la página principal",
     *     description="Devuelve la olimpiada del período activo y todos los colegios participantes con su slug para construir las URLs de cada colegio.",
     *     security={{"ApiKeyAuth":{}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Operación exitosa",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="olympic",
     *                     type="object",
     *                     @OA\Property(property="codolympic", type="integer", example=1),
     *                     @OA\Property(property="name",       type="string",  example="Olimpiada Matemática 2026"),
     *                     @OA\Property(property="period",     type="string",  example="2026-1")
     *                 ),
     *                 @OA\Property(
     *                     property="schools",
     *                     type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="codschool", type="integer", example=3),
     *                         @OA\Property(property="name",      type="string",  example="I.E. Los Próceres"),
     *                         @OA\Property(property="slug",      type="string",  example="ie-los-proceres")
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="No hay período activo o no hay olimpiada activa"),
     *     @OA\Response(response=401, description="API Key inválida o ausente")
     * )
     */
    public function home()
    {
        $olympic = $this->activeOlympic();

        if (!$olympic) {
            return response()->json([
                'success' => false,
                'message' => 'No hay olimpiada activa en este momento.',
            ], 404);
        }

        // Colegios que participan en esta olimpiada (tienen OlympicSchool registrado)
        // =============================================
        // home() — solo colegios con show_result = true
        // =============================================
        $schools = School::whereHas(
            'olympicSchools',
            fn($q) => $q->where('codolympic', $olympic->codolympic)
        )
            //->where('show_result', true) // 👈 AÑADIDO
            ->orderBy('name')
            ->get(['codschool', 'name', 'slug', 'logo']);

        return response()->json([
            'success' => true,
            'data'    => [
                'olympic' => [
                    'codolympic' => $olympic->codolympic,
                    'name'       => $olympic->name,
                    'period'     => $olympic->period?->name,
                ],
                'schools' => $schools,
            ],
        ]);
    }

    /* =============================================
       GET /api/public/schools/{slug}
       Info del colegio + niveles con sus grados disponibles
       en la olimpiada activa
    ============================================= */

    /**
     * @OA\Get(
     *     path="/public/schools/{slug}",
     *     operationId="getSchoolBySlug",
     *     tags={"Web"},
     *     summary="Información del colegio y su estructura académica",
     *     description="Devuelve los datos del colegio y los niveles educativos con sus grados que tienen resultados registrados en la olimpiada activa.",
     *     security={{"ApiKeyAuth":{}}},
     *
     *     @OA\Parameter(
     *         name="slug",
     *         in="path",
     *         required=true,
     *         description="Slug único del colegio",
     *         @OA\Schema(type="string", example="ie-los-proceres")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Operación exitosa",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="school",
     *                     type="object",
     *                     @OA\Property(property="codschool", type="integer", example=3),
     *                     @OA\Property(property="name",      type="string",  example="I.E. Los Próceres"),
     *                     @OA\Property(property="slug",      type="string",  example="ie-los-proceres")
     *                 ),
     *                 @OA\Property(
     *                     property="olympic",
     *                     type="object",
     *                     @OA\Property(property="codolympic", type="integer", example=1),
     *                     @OA\Property(property="name",       type="string",  example="Olimpiada Matemática 2026"),
     *                     @OA\Property(property="period",     type="string",  example="2026-1")
     *                 ),
     *                 @OA\Property(
     *                     property="levels",
     *                     type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="codlevel",   type="integer", example=1),
     *                         @OA\Property(property="name_large", type="string",  example="Secundaria"),
     *                         @OA\Property(property="name_short", type="string",  example="SEC"),
     *                         @OA\Property(
     *                             property="grades",
     *                             type="array",
     *                             @OA\Items(
     *                                 @OA\Property(property="codgrade",   type="integer", example=5),
     *                                 @OA\Property(property="name_large", type="string",  example="5to Grado")
     *                             )
     *                         )
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Colegio no encontrado o sin olimpiada activa"),
     *     @OA\Response(response=401, description="API Key inválida o ausente")
     * )
     */
    public function schoolBySlug(string $slug)
    {
        $school = School::where('slug', $slug)
            ->select('codschool', 'name', 'slug', 'logo', 'show_result')
            ->first();

        if (!$school) {
            return response()->json([
                'success' => false,
                'message' => 'Colegio no encontrado.',
            ], 404);
        }

        // 👇 AÑADIDO
        if (!$school->show_result) {
            return response()->json([
                'success' => false,
                'message' => 'Los resultados de este colegio no están disponibles.',
            ], 403);
        }

        $olympic = $this->activeOlympic();

        if (!$olympic) {
            return response()->json([
                'success' => false,
                'message' => 'No hay olimpiada activa en este momento.',
            ], 404);
        }

        // Obtener el OlympicSchool que vincula este colegio con la olimpiada activa
        $olympicSchool = OlympicSchool::where('codolympic', $olympic->codolympic)
            ->where('codschool', $school->codschool)
            ->first();

        if (!$olympicSchool) {
            return response()->json([
                'success' => false,
                'message' => 'Este colegio no participa en la olimpiada activa.',
            ], 404);
        }

        // Niveles y grados que tienen resultados registrados en este colegio/olimpiada
        $levels = Level::whereHas('grades', function ($q) use ($olympicSchool) {
            $q->whereHas(
                'results',
                fn($r) => $r->where('codolympic_school', $olympicSchool->codolympic_school)
            );
        })
            ->with(['grades' => function ($q) use ($olympicSchool) {
                $q->whereHas(
                    'results',
                    fn($r) => $r->where('codolympic_school', $olympicSchool->codolympic_school)
                )->orderBy('name_large')->get(['codgrade', 'codlevel', 'name_large']);
            }])
            ->orderBy('name_large')
            ->get(['codlevel', 'name_large', 'name_short'])
            ->map(fn($level) => [
                'codlevel'   => $level->codlevel,
                'name_large' => $level->name_large,
                'name_short' => $level->name_short,
                'grades'     => $level->grades->map(fn($g) => [
                    'codgrade'   => $g->codgrade,
                    'name_large' => ucfirst($g->name_large),
                    'name_short' => intval($g->name_short),
                ]),
            ]);

        return response()->json([
            'success' => true,
            'data'    => [
                'school'  => [
                    'codschool' => $school->codschool,
                    'name'      => $school->name,
                    'slug'      => $school->slug,
                    'logo'      => $school->logo_url,
                ],
                'olympic' => [
                    'codolympic' => $olympic->codolympic,
                    'name'       => $olympic->name,
                    'period'     => $olympic->period?->name,
                ],
                'levels'  => $levels,
            ],
        ]);
    }

    /* =============================================
       GET /api/public/schools/{slug}/sections
       Secciones disponibles para un grado en este colegio
       Query: ?codgrade=5
    ============================================= */

    /**
     * @OA\Get(
     *     path="/public/schools/{slug}/sections",
     *     operationId="getSchoolSections",
     *     tags={"Web"},
     *     summary="Secciones de un grado en el colegio",
     *     description="Dado un colegio (por slug) y un grado, devuelve las secciones que tienen resultados registrados en la olimpiada activa.",
     *     security={{"ApiKeyAuth":{}}},
     *
     *     @OA\Parameter(
     *         name="slug",
     *         in="path",
     *         required=true,
     *         description="Slug único del colegio",
     *         @OA\Schema(type="string", example="ie-los-proceres")
     *     ),
     *     @OA\Parameter(
     *         name="codgrade",
     *         in="query",
     *         required=true,
     *         description="ID del grado seleccionado",
     *         @OA\Schema(type="integer", example=5)
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Operación exitosa",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="codsection", type="integer", example=1),
     *                     @OA\Property(property="name_large", type="string",  example="A")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=422, description="El parámetro codgrade es requerido"),
     *     @OA\Response(response=404, description="Colegio no encontrado o sin olimpiada activa"),
     *     @OA\Response(response=401, description="API Key inválida o ausente")
     * )
     */
    public function schoolSections(Request $request, string $slug)
    {
        $codgrade = $request->query('codgrade');

        if (empty($codgrade)) {
            return response()->json([
                'success' => false,
                'message' => 'El parámetro codgrade es requerido.',
            ], 422);
        }

        $school = School::where('slug', $slug)->first();

        if (!$school) {
            return response()->json(['success' => false, 'message' => 'Colegio no encontrado.'], 404);
        }
        // AÑADIDO
        if (!$school->show_result) {
            return response()->json([
                'success' => false,
                'message' => 'Los resultados de este colegio no están disponibles.',
            ], 403);
        }

        $olympic = $this->activeOlympic();

        if (!$olympic) {
            return response()->json(['success' => false, 'message' => 'No hay olimpiada activa.'], 404);
        }

        $olympicSchool = OlympicSchool::where('codolympic', $olympic->codolympic)
            ->where('codschool', $school->codschool)
            ->first();

        if (!$olympicSchool) {
            return response()->json(['success' => false, 'message' => 'Este colegio no participa en la olimpiada activa.'], 404);
        }

        // Secciones que tienen al menos un resultado en este colegio/olimpiada/grado
        $sections = Section::whereHas('results', function ($q) use ($olympicSchool, $codgrade) {
            $q->where('codolympic_school', $olympicSchool->codolympic_school)
                ->where('codgrade', $codgrade);
        })
            ->orderBy('name_large')
            ->get(['codsection', 'name_large']);

        return response()->json([
            'success' => true,
            'data'    => $sections,
        ]);
    }

    /* =============================================
       GET /api/public/schools/{slug}/results
       Resultados de un colegio con filtros opcionales
       Query: ?codgrade=5&codsection=1&keyword=Alvarez
    ============================================= */

    /**
     * @OA\Get(
     *     path="/public/schools/{slug}/results",
     *     operationId="getSchoolResults",
     *     tags={"Web"},
     *     summary="Resultados de un colegio",
     *     description="Devuelve los resultados del colegio en la olimpiada activa. Se puede filtrar por grado, sección y buscar por nombre, apellidos o DNI.",
     *     security={{"ApiKeyAuth":{}}},
     *
     *     @OA\Parameter(
     *         name="slug",
     *         in="path",
     *         required=true,
     *         description="Slug único del colegio",
     *         @OA\Schema(type="string", example="ie-los-proceres")
     *     ),
     *     @OA\Parameter(
     *         name="codgrade",
     *         in="query",
     *         required=false,
     *         description="Filtrar por grado",
     *         @OA\Schema(type="integer", example=5)
     *     ),
     *     @OA\Parameter(
     *         name="codsection",
     *         in="query",
     *         required=false,
     *         description="Filtrar por sección",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="keyword",
     *         in="query",
     *         required=false,
     *         description="Buscar por nombre, apellidos o DNI (parcial)",
     *         @OA\Schema(type="string", example="Alvarez")
     *     ),
     *     @OA\Parameter(
     *         name="page",     in="query", required=false,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page", in="query", required=false,
     *         description="Máximo 100",
     *         @OA\Schema(type="integer", example=20)
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Operación exitosa",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/ResultItem")
     *             ),
     *             @OA\Property(
     *                 property="pagination",
     *                 type="object",
     *                 @OA\Property(property="total",        type="integer", example=30),
     *                 @OA\Property(property="per_page",     type="integer", example=20),
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="last_page",    type="integer", example=2)
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Colegio no encontrado o sin olimpiada activa"),
     *     @OA\Response(response=401, description="API Key inválida o ausente")
     * )
     */
    public function schoolResults(Request $request, string $slug)
    {
        $school = School::where('slug', $slug)->first();

        if (!$school) {
            return response()->json(['success' => false, 'message' => 'Colegio no encontrado.'], 404);
        }

        // AÑADIDO
        if (!$school->show_result) {
            return response()->json([
                'success' => false,
                'message' => 'Los resultados de este colegio no están disponibles.',
            ], 403);
        }

        $olympic = $this->activeOlympic();

        if (!$olympic) {
            return response()->json(['success' => false, 'message' => 'No hay olimpiada activa.'], 404);
        }

        $olympicSchool = OlympicSchool::where('codolympic', $olympic->codolympic)
            ->where('codschool', $school->codschool)
            ->first();

        if (!$olympicSchool) {
            return response()->json(['success' => false, 'message' => 'Este colegio no participa en la olimpiada activa.'], 404);
        }

        $perPage   = min((int) $request->query('per_page', 20), 100);
        $codgrade  = $request->query('codgrade');
        $codsection = $request->query('codsection');
        $keyword   = $request->query('keyword');

        $query = Result::with(
            'olympic_school.olympic.period',
            'olympic_school.school',
            'student.person',
            'grade',
            'section'
        )
            ->where('codolympic_school', $olympicSchool->codolympic_school)
            ->orderBy('position')
            ->orderBy('score', 'DESC');

        if (!empty($codgrade)) {
            $query->where('codgrade', $codgrade);
        }

        if (!empty($codsection)) {
            $query->where('codsection', $codsection);
        }

        if (!empty($keyword)) {
            $query->whereHas(
                'student.person',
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
       ──────────────────────────────────────────
       ENDPOINTS LEGACY (se conservan intactos)
       ──────────────────────────────────────────
    ============================================= */

    /**
     * @OA\Get(
     *     path="/public/periods",
     *     operationId="getPeriods",
     *     tags={"Períodos"},
     *     summary="Lista de períodos académicos",
     *     description="Devuelve todos los períodos para poblar el dropdown 'Periodo Académico'.",
     *     security={{"ApiKeyAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Operación exitosa",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="codperiod",  type="integer", example=1),
     *                     @OA\Property(property="name",       type="string",  example="2026-1"),
     *                     @OA\Property(property="is_active",  type="boolean", example=true)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="API Key inválida o ausente")
     * )
     */
    public function periods()
    {
        $periods = Period::orderBy('name', 'DESC')->get(['codperiod', 'name', 'is_active']);

        return response()->json(['success' => true, 'data' => $periods]);
    }

    /**
     * @OA\Get(
     *     path="/public/filters",
     *     operationId="getFilters",
     *     tags={"Filtros"},
     *     summary="Datos para los selectores del formulario",
     *     description="Devuelve niveles, olimpiadas, colegios, grados y secciones. Si se pasa codperiod se filtra a ese período.",
     *     security={{"ApiKeyAuth":{}}},
     *     @OA\Parameter(name="codperiod", in="query", required=false, @OA\Schema(type="integer", example=1)),
     *     @OA\Response(response=200, description="Operación exitosa"),
     *     @OA\Response(response=401, description="API Key inválida o ausente")
     * )
     */
    public function filters(Request $request)
    {
        $codperiod = $request->query('codperiod');

        $olympicsQuery = Olympic::with('period')->orderBy('name');
        if (!empty($codperiod)) {
            $olympicsQuery->whereHas('period', fn($q) => $q->where('codperiod', $codperiod));
        }
        $olympics = $olympicsQuery->get(['codolympic', 'codperiod', 'name']);

        $schools = School::whereHas('olympicSchools.olympic', function ($q) use ($codperiod) {
            if (!empty($codperiod)) {
                $q->whereHas('period', fn($p) => $p->where('codperiod', $codperiod));
            }
        })->orderBy('name')->get(['codschool', 'name']);

        $levels = Level::whereHas('grades', function ($q) use ($codperiod) {
            $q->whereHas('results', function ($r) use ($codperiod) {
                if (!empty($codperiod)) {
                    $r->whereHas(
                        'olympic_school.olympic',
                        fn($o) => $o->whereHas('period', fn($p) => $p->where('codperiod', $codperiod))
                    );
                }
            });
        })->orderBy('name_large')->get(['codlevel', 'name_large', 'name_short']);

        $grades = Grade::with('level:codlevel,name_large,name_short')
            ->orderBy('name_short')
            ->get(['codgrade', 'codlevel', 'name_large', 'name_short']);

        $sections = Section::orderBy('name_large')->get(['codsection', 'name_large']);

        return response()->json([
            'success' => true,
            'data'    => [
                'levels'   => $levels,
                'olympics' => $olympics,
                'schools'  => $schools,
                'grades'   => $grades,
                'sections' => $sections,
            ],
        ]);
    }

    /**
     * @OA\Get(
     *     path="/public/results",
     *     operationId="getResults",
     *     tags={"Resultados"},
     *     summary="Listado paginado de resultados",
     *     description="Devuelve los resultados con filtros opcionales y paginación. El DNI siempre se devuelve enmascarado.",
     *     security={{"ApiKeyAuth":{}}},
     *     @OA\Parameter(name="codperiod",  in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="codolympic", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="codschool",  in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="codlevel",   in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="codgrade",   in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="codsection", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="keyword",    in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="page",       in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="per_page",   in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Operación exitosa"),
     *     @OA\Response(response=401, description="API Key inválida o ausente")
     * )
     */
    public function results(Request $request)
    {
        $perPage   = min((int) $request->query('per_page', 20), 100);
        $olympicId = $request->query('codolympic');
        $schoolId  = $request->query('codschool');
        $gradeId   = $request->query('codgrade');
        $sectionId = $request->query('codsection');
        $codperiod = $request->query('codperiod');
        $keyword   = $request->query('keyword');
        $codlevel  = $request->query('codlevel');

        $query = Result::with(
            'olympic_school.olympic.period',
            'olympic_school.school',
            'student.person',
            'grade',
            'section'
        )->orderBy('position')->orderBy('score', 'DESC');

        $query->whereHas(
            'olympic_school.school',
            fn($q) => $q->where('show_result', true)
        );

        if (!empty($codperiod)) {
            $query->whereHas(
                'olympic_school.olympic',
                fn($q) => $q->whereHas('period', fn($p) => $p->where('codperiod', $codperiod))
            );
        }
        if (!empty($olympicId)) {
            $query->whereHas('olympic_school', fn($q) => $q->where('codolympic', $olympicId));
        }
        if (!empty($schoolId)) {
            $query->whereHas('olympic_school', fn($q) => $q->where('codschool', $schoolId));
        }
        if (!empty($codlevel)) {
            $query->whereHas('grade', fn($q) => $q->where('codlevel', $codlevel));
        }
        if (!empty($gradeId)) {
            $query->where('codgrade', $gradeId);
        }
        if (!empty($sectionId)) {
            $query->where('codsection', $sectionId);
        }
        if (!empty($keyword)) {
            $query->whereHas(
                'student.person',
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

    /**
     * @OA\Get(
     *     path="/public/results/search",
     *     operationId="searchResultsByDni",
     *     tags={"Resultados"},
     *     summary="Buscar resultados por DNI exacto",
     *     description="Devuelve todos los resultados históricos de un estudiante buscando por su DNI exacto.",
     *     security={{"ApiKeyAuth":{}}},
     *     @OA\Parameter(name="dni", in="query", required=true, @OA\Schema(type="string", example="72839145")),
     *     @OA\Response(response=200, description="Estudiante encontrado"),
     *     @OA\Response(response=404, description="No se encontraron resultados"),
     *     @OA\Response(response=422, description="El parámetro dni es requerido"),
     *     @OA\Response(response=401, description="API Key inválida o ausente")
     * )
     */
    public function searchByDni(Request $request)
    {
        $dni = trim($request->query('dni', ''));

        if (empty($dni)) {
            return response()->json(['success' => false, 'message' => 'El parámetro dni es requerido.'], 422);
        }

        $results = Result::with(
            'olympic_school.olympic.period',
            'olympic_school.school',
            'student.person',
            'grade',
            'section'
        )->whereHas('student.person', fn($p) => $p->where('identify_number', $dni))
            ->whereHas(
                'olympic_school.school',
                fn($q) => $q->where('show_result', true)
            )
            ->orderBy('position')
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
       El DNI siempre se enmascara (ej: 7283****)
    ============================================= */
    private function formatResult(Result $r): array
    {
        $dni = $r->student?->person?->identify_number ?? '';

        $dniMasked = preg_match('/^\d{8}$/', $dni)
            ? substr($dni, 0, 4) . '****'
            : $dni;

        return [
            'position'         => $r->position,
            'score'            => $r->score,
            'type_scholarship' => $r->type_scholarship,
            'student'          => [
                'dni'      => $dniMasked,
                'fullname' => trim(
                    $r->student?->person?->lastname_father . ' ' .
                        $r->student?->person?->lastname_mom    . ' ' .
                        $r->student?->person?->firstname
                ),
            ],
            'olympic'  => $r->olympic_school?->olympic?->name,
            'period'   => $r->olympic_school?->olympic?->period?->name,
            'school'   => $r->olympic_school?->school?->name,
            'grade'    => ucfirst($r->grade?->name_large),
            'section'  => $r->section?->name_large,
        ];
    }
}
