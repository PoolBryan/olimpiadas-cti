<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\Section;
use App\Models\System\OlympicSchool;
use App\Models\System\Olympic;
use App\Models\System\Result;
use App\Models\System\School;
use App\Models\System\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\ResultExport;
use Maatwebsite\Excel\Facades\Excel;

class ScholarshipRecipientController extends Controller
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
            'title'       => 'Becados',
            'title_form'  => 'becado',
            'view'        => 'list',
            'controller'  => 'scholarship_recipient',
            'totalRecord' => Result::whereIn('type_scholarship', ['BC', 'BM'])->count(),
        ];
        $this->keyword = null;
    }

    /* =============================================
       INDEX
    ============================================= */
    public function index()
    {
        $data = Result::with(
            'olympic_school.olympic',
            'olympic_school.school',
            'student.person',
            'grade',
            'section'
        )->whereIn('type_scholarship', ['BC', 'BM'])
            ->orderBy('codresult', 'DESC')->limit($this->perPage)->get();

        // Olimpiadas con su periodo, para mostrar "Periodo - Olimpiada" en el filtro.
        // El periodo activo va primero, y dentro de cada periodo, la olimpiada más reciente.
        // Solo escolares: las universitarias manejan sus becas aparte.
        $olympics = Olympic::with('period')
            ->where('type', Olympic::TYPE_SCHOOL)
            ->orderBy('codperiod', 'DESC')
            ->orderBy('codolympic', 'DESC')
            ->get()
            ->sortByDesc(fn($o) => (int) (bool) $o->period?->is_active)
            ->values();

        // Olimpiada por defecto: la primera del periodo activo (si existe)
        $defaultOlympic = $olympics->first(fn($o) => (bool) $o->period?->is_active);

        $grades   = Grade::orderBy('name_large')->get();
        $sections = Section::orderBy('name_large')->get();

        return view('scholarship_recipient.list', [
            'extend'         => $this->extend,
            'data'           => $data,
            'olympics'       => $olympics,
            'defaultOlympic' => $defaultOlympic,
            'grades'         => $grades,
            'sections'       => $sections,
        ]);
    }

    /* =============================================
       RECORDS (paginación + filtros)
    ============================================= */
    public function records($from, $to, $keyword = null)
    {
        $olympicId = request()->query('olympic');
        $schoolId  = request()->query('school');
        $gradeId   = request()->query('grade');
        $sectionId = request()->query('section');

        $query = Result::with(
            'olympic_school.olympic',
            'olympic_school.school',
            'student.person',
            'grade.level',
            'section'
        )->orderBy('position')->orderBy('score', 'DESC');

        // Filtro olimpiada
        if (!empty($olympicId) && $olympicId !== 'null') {
            $query->whereHas(
                'olympic_school',
                fn($q) => $q->where('codolympic', $olympicId)
            );
        }

        // Filtro colegio
        if (!empty($schoolId) && $schoolId !== 'null') {
            $query->whereHas(
                'olympic_school',
                fn($q) => $q->where('codschool', $schoolId)
            );
        }

        // Filtro grado
        if (!empty($gradeId) && $gradeId !== 'null') {
            $query->where('codgrade', $gradeId);
        }

        // Filtro sección
        if (!empty($sectionId) && $sectionId !== 'null') {
            $query->where('codsection', $sectionId);
        }

        $scholarshipId = request()->query('scholarship');

        // Filtro tipo de beca
        if (!empty($scholarshipId) && $scholarshipId !== 'null') {
            $query->where('type_scholarship', $scholarshipId);
        } else {
            $query->whereIn('type_scholarship', ['BC', 'BM']);
        }
        // Búsqueda por nombre / DNI
        if (!empty($keyword) && $keyword !== 'null') {
            $query->whereHas(
                'student.person',
                fn($p) => $p->where('firstname', 'ILIKE', "%{$keyword}%")
                    ->orWhere('lastname_father', 'ILIKE', "%{$keyword}%")
                    ->orWhere('identify_number', 'ILIKE', "%{$keyword}%")
            );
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
       EXPORT PDF
    ============================================= */

    public function exportPdf(Request $request)
    {
        $olympicId     = $request->query('olympic');
        $schoolId      = $request->query('school');
        $gradeId       = $request->query('grade');
        $sectionId     = $request->query('section');
        $scholarshipId = $request->query('scholarship'); // NUEVO: filtro tipo de beca
        $keyword       = $request->query('keyword');

        $query = Result::with(
            'olympic_school.olympic',
            'olympic_school.school',
            'student.person',
            'grade.level',
            'section'
        )->orderBy('codgrade')->orderBy('type_scholarship')->orderBy('score', 'DESC');

        if (!empty($olympicId)) {
            $query->whereHas('olympic_school', fn($q) => $q->where('codolympic', $olympicId));
        }
        if (!empty($schoolId)) {
            $query->whereHas('olympic_school', fn($q) => $q->where('codschool', $schoolId));
        }
        if (!empty($gradeId))   $query->where('codgrade',   $gradeId);
        if (!empty($sectionId)) $query->where('codsection', $sectionId);

        // DESPUÉS
        if (!empty($scholarshipId) && $scholarshipId !== 'null') {
            // Filtro específico seleccionado: BC o BM
            $query->where('type_scholarship', $scholarshipId);
        } else {
            // Sin filtro: mostrar solo los que tienen alguna beca (BC o BM)
            $query->whereIn('type_scholarship', ['BC', 'BM']);
        }

        if (!empty($keyword)) {
            $query->whereHas(
                'student.person',
                fn($p) =>
                $p->where('firstname',        'ILIKE', "%{$keyword}%")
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

        // Lema del año, editable por .env
        $anioLema = env('ANIO_LEMA');

        $pdf = Pdf::loadView('scholarship_recipient.scholarship_export-pdf', compact(
            'data',
            'olympicInfo',
            'schoolInfo',
            'gradeInfo',
            'sectionInfo',
            'logoBase64',
            'logoSchoolBase64',
            'anioLema'
        ))->setPaper('a4', 'portrait');

        // Construir nombre descriptivo del archivo
        $nameParts = ['BECADOS'];

        // if (!empty($olympicId) && $olympicInfo) {
        //     $nameParts[] = str($olympicInfo->name)->slug('_')->upper();
        // }
        if (!empty($schoolId) && $schoolInfo) {
            $nameParts[] = str($schoolInfo->name)->slug('_')->upper();
        }
        if (!empty($gradeId) && $gradeInfo) {
            $nameParts[] = str($gradeInfo->name_large)->slug('_')->upper();
        }
        if (!empty($sectionId) && $sectionInfo) {
            $nameParts[] = 'SEC_' . strtoupper($sectionInfo->name_large);
        }
        if (!empty($scholarshipId) && $scholarshipId !== 'null') {
            $nameParts[] = $scholarshipId; // BC o BM
        }

        $filename = implode('_', $nameParts) . '_' . now()->format('Ymd_His') . '.pdf';

        return $pdf->download($filename);
    }

    public function exportPdfSingle($id)
    {
        $result = Result::with(
            'olympic_school.olympic',
            'olympic_school.school',
            'student.person',
            'grade.level',
            'section'
        )->findOrFail($id);

        $data = collect([$result]);

        $olympicInfo = $result->olympic_school?->olympic;
        $schoolInfo  = $result->olympic_school?->school;
        $gradeInfo   = $result->grade;
        $sectionInfo = $result->section;

        // Logos — mismo bloque que exportPdf
        $logoPath   = public_path('img/logo_cti.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;

        $logoPathSchool   = public_path('img/logo_unsm.png');
        $logoSchoolBase64 = file_exists($logoPathSchool)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPathSchool)) : null;

        // Lema del año, editable por .env
        $anioLema = env('ANIO_LEMA');

        $pdf = Pdf::loadView('scholarship_recipient.scholarship_export-pdf', compact(
            'data',
            'olympicInfo',
            'schoolInfo',
            'gradeInfo',
            'sectionInfo',
            'logoBase64',
            'logoSchoolBase64',
            'anioLema'
        ))->setPaper('a4', 'portrait');

        $person   = $result->student?->person;
        $filename = 'BECADO_' . str($person?->lastname_father . '_' . $person?->firstname)->slug('_')->upper()
            . '_' . now()->format('Ymd_His') . '.pdf';

        return $pdf->download($filename);
    }
}
