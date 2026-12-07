<?php

namespace App\Http\Controllers;

use App\Models\System\Assistance;
use App\Models\System\AssistanceSession;
use App\Models\System\Course;
use App\Models\System\CourseModule;
use App\Models\System\Enrollment;
use App\Models\System\Student;
use App\Models\System\StudentNote;
use App\Models\System\UserCourse;
use App\Services\FpdfInforme;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CourseReportController extends Controller
{
    protected array $extend;

    private const MONTHS_ES = [
        '01' => 'ENERO',   '02' => 'FEBRERO',  '03' => 'MARZO',
        '04' => 'ABRIL',   '05' => 'MAYO',      '06' => 'JUNIO',
        '07' => 'JULIO',   '08' => 'AGOSTO',    '09' => 'SEPTIEMBRE',
        '10' => 'OCTUBRE', '11' => 'NOVIEMBRE', '12' => 'DICIEMBRE',
    ];

    private const ATT_SYMBOLS = [
        'present' => 'A',
        'absent'  => 'F',
        'late'    => 'T',
        'justify' => 'FJ',
    ];

    public function __construct()
    {
        $this->extend = [
            'title'       => 'Informe de Curso',
            'title_form'  => 'informe',
            'controller'  => 'course_report',
            'view'        => 'list',
            'totalRecord' => 0,
        ];
    }

    public function index()
    {
        $userCourseIds = UserCourse::where('coduser', Auth::id())->pluck('codcourse');

        return view('course_report.list', [
            'extend'  => $this->extend,
            'courses' => Course::where('status', 'A')
                ->whereIn('codcourse', $userCourseIds)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function exportPdf(Request $request)
    {
        $request->validate([
            'informe_num'   => 'required|string|max:30',
            'informe_ini'   => 'required|string|max:10',
            'anio_lema'     => 'nullable|string|max:200',
            'al_nombre'     => 'required|string|max:200',
            'al_cargo'      => 'required|string|max:200',
            'de_nombre'     => 'required|string|max:200',
            'de_cargo'      => 'required|string|max:200',
            'asunto'        => 'required|string|max:200',
            'fecha_informe' => 'required|date',
            'codcourse'     => 'required|integer',
            'horario'       => 'nullable|string|max:100',
            'fecha_inicio'  => 'required|date',
            'fecha_fin'     => 'required|date',
            'aula'          => 'required|string|max:100',
            'evidencias'    => 'nullable|array|max:6',
            'evidencias.*'  => 'nullable|image|mimes:png,jpg,jpeg|max:5120',
        ]);

        // Temporales de evidencias
        $evidImgs = [];
        $evidTmps = [];
        if ($request->hasFile('evidencias')) {
            foreach ($request->file('evidencias') as $file) {
                if (!$file || !$file->isValid()) continue;
                $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg');
                $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('ev_') . '.' . $ext;
                copy($file->getPathname(), $tmp);
                $evidImgs[] = $tmp;
                $evidTmps[] = $tmp;
            }
        }

        $pivot    = $this->buildNotesPivot($request->codcourse);
        $attPivot = $this->buildAttendancePivot(
            $request->codcourse,
            $request->fecha_inicio,
            $request->fecha_fin
        );

        $formData               = $request->all();
        $formData['evid_imgs']  = $evidImgs;

        $pdfData  = $this->buildFpdf($formData, $pivot, $attPivot);
        $code     = $pivot['courseInfo']->code ?? 'INF';
        $filename = 'Informe_' . $code . '_' . now()->format('Ymd') . '.pdf';

        // Limpiar temporales
        foreach ($evidTmps as $tmp) if (file_exists($tmp)) @unlink($tmp);

        return response($pdfData, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PIVOT DE NOTAS
    // ─────────────────────────────────────────────────────────────────────────

    private function buildNotesPivot(string $courseId): array
    {
        $courseInfo  = Course::findOrFail($courseId);
        $modules     = CourseModule::where('codcourse', $courseId)->where('status', 'A')->orderBy('order')->get();
        $enrollments = Enrollment::with('student.person')
            ->where('codcourse', $courseId)->where('status', 'A')->get()
            ->filter(fn($e) => $e->student?->person)
            ->sortBy(fn($e) => ($e->student?->person->lastname_father ?? '') . ($e->student?->person->lastname_mom ?? ''));

        $notes = StudentNote::whereIn('codenrollment', $enrollments->pluck('codenrollment'))
            ->whereIn('codcourse_module', $modules->pluck('codcourse_module'))
            ->get()->groupBy('codenrollment');

        $rows = [];
        $approvedCount = 0;
        $noEvalCount   = 0;

        foreach ($enrollments->values() as $i => $enrollment) {
            $person      = $enrollment->student->person;
            $enrollNotes = $notes->get($enrollment->codenrollment, collect())->keyBy('codcourse_module');
            $scoreData   = [];
            $scoreSum    = 0;
            $scoreCount  = 0;

            foreach ($modules as $mod) {
                $score = $enrollNotes->get($mod->codcourse_module)?->score;
                $scoreData[$mod->codcourse_module] = $score;
                if ($score !== null) { $scoreSum += (float) $score; $scoreCount++; }
            }

            if ($scoreCount === 0)                           $noEvalCount++;
            elseif (($scoreSum / $scoreCount) >= 14)        $approvedCount++;

            $rows[] = [
                'n'      => $i + 1,
                'dni'    => $person->identify_number ?? '',
                'name'   => trim(($person->lastname_father ?? '') . ' ' . ($person->lastname_mom ?? '') . ' ' . ($person->firstname ?? '')),
                'scores' => $scoreData,
            ];
        }

        return [
            'rows' => $rows, 'modules' => $modules, 'courseInfo' => $courseInfo,
            'totalStudents' => $enrollments->count(), 'approvedCount' => $approvedCount, 'noEvalCount' => $noEvalCount,
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PIVOT DE ASISTENCIA
    // ─────────────────────────────────────────────────────────────────────────

    private function buildAttendancePivot(string $courseId, string $dateFrom, string $dateTo): array
    {
        $sessions = AssistanceSession::where('codcourse', $courseId)
            ->whereDate('date', '>=', $dateFrom)
            ->whereDate('date', '<=', $dateTo)
            ->orderBy('date')->get();

        $sessionIds  = $sessions->pluck('codassistance_session');
        // Solo estudiantes con matrícula activa (excluye retirados y eliminados)
        $enrolledIds = Enrollment::where('codcourse', $courseId)->where('status', 'A')->pluck('codstudent');

        $students = Student::with('person')
            ->whereIn('codstudent', $enrolledIds)->get()
            ->sortBy(fn($s) => ($s->person->lastname_father ?? '') . ($s->person->lastname_mom ?? ''));

        $attendances = Assistance::whereIn('codassistance_session', $sessionIds)->get()
            ->keyBy(fn($a) => $a->codstudent . '_' . $a->codassistance_session);

        $rows = [];
        foreach ($students->values() as $idx => $student) {
            $person = $student->person;
            $sessionData = [];
            foreach ($sessions as $session) {
                $att = $attendances->get($student->codstudent . '_' . $session->codassistance_session);
                $sessionData[$session->codassistance_session] = $att ? (self::ATT_SYMBOLS[$att->status] ?? '') : '';
            }
            $rows[] = [
                'n'    => $idx + 1,
                'name' => trim(($person->lastname_father ?? '') . ' ' . ($person->lastname_mom ?? '') . ' ' . ($person->firstname ?? '')),
                'data' => $sessionData,
            ];
        }

        $rangeLabel = '';
        if ($sessions->isNotEmpty()) {
            $first = Carbon::parse($sessions->first()->date);
            $last  = Carbon::parse($sessions->last()->date);
            $rangeLabel = $first->day . ' DE ' . self::MONTHS_ES[$first->format('m')]
                . ' – ' . $last->day . ' DE ' . self::MONTHS_ES[$last->format('m')] . ' ' . $last->year;
        }

        return ['rows' => $rows, 'sessions' => $sessions, 'rangeLabel' => $rangeLabel, 'totalStudents' => $students->count()];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // CONSTRUIR PDF
    // ─────────────────────────────────────────────────────────────────────────

    private function buildFpdf(array $data, array $pivot, array $attPivot): string
    {
        $enc = fn(string $s): string => mb_convert_encoding($s, 'Windows-1252', 'UTF-8');

        // Inyectar courseInfo en $data para que los helpers puedan accederlo
        $data['courseInfo'] = $pivot['courseInfo'];

        $pdf = new FpdfInforme('P', 'mm', 'A4');
        $pdf->AliasNbPages();
        $pdf->SetAutoPageBreak(true, 16);
        $pdf->SetMargins(18, 40, 18);
        $pdf->SetLineWidth(0.2);

        // Lema del año (dinámico desde el formulario)
        if (!empty($data['anio_lema'])) {
            $pdf->anioLema = $data['anio_lema'];
        }

        // ── PÁGINA 1: CARTA FORMAL ───────────────────────────────────────────
        $pdf->AddPage();
        $pw = $pdf->GetPageWidth() - 36;

        // Título subrayado
        $title = 'INFORME N° ' . $data['informe_num'] . '-UNSM/FISI/CTI-' . $data['informe_ini'];
        $pdf->SetFont('Helvetica', 'BU', 11);
        $pdf->SetTextColor(15, 23, 42);
        $pdf->Cell($pw, 7, $enc($title), 0, 1, 'C');
        $pdf->Ln(5);

        // Campos AL / DE / ASUNTO / FECHA
        $lw = 22;
        $cw = 8;
        $vw = $pw - $lw - $cw;

        $drawField = function(string $label, string $val1, string $val2 = '') use ($pdf, $enc, $lw, $cw, $vw) {
            $pdf->SetFont('Helvetica', 'B', 11);
            $pdf->SetTextColor(15, 23, 42);
            $pdf->Cell($lw, 6.5, $enc($label), 0, 0, 'L');
            $pdf->Cell($cw, 6.5, ':', 0, 0, 'C');
            $pdf->SetFont('Helvetica', '', 11);
            $pdf->Cell($vw, 6.5, $enc($val1), 0, 1, 'L');
            if ($val2 !== '') {
                $pdf->Cell($lw + $cw, 5.5, '', 0, 0);
                $pdf->Cell($vw, 5.5, $enc($val2), 0, 1, 'L');
            }
        };

        $drawField('AL',     strtoupper($data['al_nombre']), strtoupper($data['al_cargo']));
        $pdf->Ln(2);
        $drawField('DE',     strtoupper($data['de_nombre']), strtoupper($data['de_cargo']));
        $pdf->Ln(2);
        $drawField('ASUNTO', strtoupper($data['asunto']));
        $pdf->Ln(2);

        $fi      = Carbon::parse($data['fecha_informe']);
        $fechaEs = $fi->day . ' DE ' . self::MONTHS_ES[$fi->format('m')] . ' DE ' . $fi->year;
        $drawField('FECHA', strtoupper($fechaEs));
        $pdf->Ln(4);

        // Doble línea separadora
        $pdf->drawSeparatorLine();
        $pdf->Ln(6);

        // Párrafo 1
        $fIni       = Carbon::parse($data['fecha_inicio']);
        $fFin       = Carbon::parse($data['fecha_fin']);
        $rangeStr   = $fIni->format('d/m/Y') . ' al ' . $fFin->format('d/m/Y');
        $courseName = $pivot['courseInfo']->name ?? '';

        $pdf->SetFont('Helvetica', '', 11);
        $pdf->SetTextColor(30, 41, 59);
        $pdf->MultiCell($pw, 6,
            $enc('Por medio de la presente me dirijo a usted para saludarlo cordialmente y, al mismo tiempo, '
                . 'aprovechar la oportunidad para hacerle llegar el informe de notas del curso '
                . '"' . $courseName . '", dictado de forma presencial en el ' . $data['aula'] . '.'),
            0, 'J'
        );
        $pdf->Ln(3);

        // Párrafo 2
        $pdf->MultiCell($pw, 6,
            $enc('Esperando haber informado las notas correspondientes, me despido de Usted no sin antes '
                . 'manifestarle los sentimientos de mi mayor consideración y estima personal.'),
            0, 'J'
        );
        $pdf->Ln(4);

        // Nota al pie de la carta
        $pdf->SetFont('Helvetica', '', 11);
        $pdf->Cell($pw, 6, $enc('Nota: Adjunto, acta de evaluación, registro de notas y evidencias.'), 0, 1, 'L');
        $pdf->Ln(8);

        // Atentamente — el espacio en blanco queda para el sello de firma
        // (se estampa luego en el módulo Firmar Documentos)
        $pdf->SetFont('Helvetica', '', 11);
        $pdf->Cell(0, 6, $enc('Atentamente,'), 0, 1, 'L');
        $pdf->Ln(35);

        // Archivo.
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetTextColor(30, 41, 59);
        $pdf->Cell(0, 6, $enc('Archivo.'), 0, 1, 'L');

        // ── PÁGINA 2: ACTA DE EVALUACIÓN ────────────────────────────────────
        $pdf->AddPage('P');
        $pdf->SetMargins(18, 38, 18);
        $pw = $pdf->GetPageWidth() - 36;

        $this->buildActaPage($pdf, $enc, $pw, $data, $pivot);

        // ── PÁGINA 3: CONTROL DE ASISTENCIA ─────────────────────────────────
        $numSess = $attPivot['sessions']->count();
        $orient  = $numSess > 15 ? 'L' : 'P';
        $pdf->AddPage($orient);
        $pdf->SetMargins(15, 38, 15);
        $pw = $pdf->GetPageWidth() - 30;

        $this->buildAttendancePage($pdf, $enc, $pw, $data, $attPivot);

        // ── PÁGINA 4: EVIDENCIAS ─────────────────────────────────────────────
        if (!empty($data['evid_imgs'])) {
            $pdf->AddPage('P');
            $pdf->SetMargins(15, 40, 15);
            $pw = $pdf->GetPageWidth() - 30;
            $this->buildEvidenciasPage($pdf, $enc, $pw, $data);
        }

        return (string) $pdf->Output('S');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PÁGINA 2: ACTA DE EVALUACIÓN ACADÉMICA
    // ─────────────────────────────────────────────────────────────────────────

    private function buildActaPage(FpdfInforme $pdf, callable $enc, float $pw, array $data, array $pivot): void
    {
        $modules = $pivot['modules'];
        $rows    = $pivot['rows'];
        $numMod  = $modules->count();
        $rowH    = 6;

        // Título
        $pdf->SetFont('Helvetica', 'BU', 11);
        $pdf->SetTextColor(15, 23, 42);
        $pdf->Cell($pw, 7, $enc('ACTA DE EVALUACIÓN ACADÉMICA'), 0, 1, 'C');
        $pdf->Ln(4);

        // Bloque info del curso
        $this->drawCourseInfoBlock($pdf, $enc, $pw, $data, mb_strtoupper($data['de_nombre'], 'UTF-8'));
        $pdf->Ln(5);

        // Columnas: sin N°, DNI + Nombre + módulos
        $wDni  = 26;
        $wMod  = max(14, min(24, ($pw - $wDni) / max($numMod + 1, 2)));
        $wName = $pw - $wDni - ($numMod * $wMod);

        // Cabecera
        $pdf->SetLineWidth(0.3);
        $pdf->SetFont('Helvetica', 'B', 8);
        $pdf->SetFillColor(15, 23, 42);
        $pdf->SetDrawColor(15, 23, 42);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->Cell($wDni,  $rowH, 'DNI',                          1, 0, 'C', true);
        $pdf->Cell($wName, $rowH, $enc(' NOMBRE COMPLETO'),        1, 0, 'L', true);
        $pdf->SetFillColor(0, 176, 202);
        $pdf->SetDrawColor(0, 154, 178);
        foreach ($modules as $mod) {
            $mName = $enc(mb_strtoupper($mod->name, 'UTF-8'));
            while ($pdf->GetStringWidth($mName) > $wMod - 1 && strlen($mName) > 0) {
                $mName = substr($mName, 0, -1);
            }
            $pdf->Cell($wMod, $rowH, $mName, 1, 0, 'C', true);
        }
        $pdf->Ln();
        $pdf->SetLineWidth(0.2);

        // Filas
        foreach ($rows as $i => $row) {
            $pdf->SetFillColor(...($i % 2 !== 0 ? [248, 250, 252] : [255, 255, 255]));
            $pdf->SetDrawColor(226, 232, 240);

            $pdf->SetFont('Helvetica', '', 8);
            $pdf->SetTextColor(100, 116, 139);
            $pdf->Cell($wDni, $rowH, $enc($row['dni']), 1, 0, 'C', true);

            $pdf->SetFont('Helvetica', 'B', 8);
            $pdf->SetTextColor(15, 23, 42);
            $name = $enc($row['name']);
            if ($pdf->GetStringWidth($name) > $wName - 3) {
                while ($pdf->GetStringWidth($name . '..') > $wName - 3 && strlen($name) > 0) $name = substr($name, 0, -1);
                $name .= '..';
            }
            $pdf->Cell($wName, $rowH, ' ' . $name, 1, 0, 'L', true);

            $pdf->SetFont('Helvetica', 'B', 8.5);
            foreach ($modules as $mod) {
                $score = $row['scores'][$mod->codcourse_module] ?? null;
                if ($score === null) {
                    $pdf->SetTextColor(148, 163, 184);
                    $pdf->Cell($wMod, $rowH, 'N.E.', 1, 0, 'C', true);
                } else {
                    $s = (float) $score;
                    [$r, $g, $b] = $s >= 14 ? [34, 120, 0] : [185, 30, 30];
                    $pdf->SetTextColor($r, $g, $b);
                    $pdf->Cell($wMod, $rowH, number_format($s, 0), 1, 0, 'C', true);
                }
            }
            $pdf->Ln();
        }

        // Nota N.E.
        $pdf->Ln(4);
        $pdf->SetFont('Helvetica', '',8);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->Cell(0, 5, $enc('N.E. = No Evaluado'), 0, 1, 'L');
        $pdf->Ln(1);

        // Resumen + Fecha en misma fila
        $total    = $pivot['totalStudents'];
        $approved = $pivot['approvedCount'];
        $noEval   = $pivot['noEvalCount'];
        $pct      = fn($n) => $total > 0 ? round($n * 100 / $total) : 0;

        $summItems = [
            [$enc('RESUMEN'), $enc('Nº'), '%'],
            [$enc('Alumnos Matriculados'), $total,    $pct($total)],
            [$enc('Alumnos Aprobados'),    $approved, $pct($approved)],
            [$enc('Alumnos No Evaluados'), $noEval,   $pct($noEval)],
        ];

        $pdf->SetDrawColor(100, 116, 139);
        $summY = $pdf->GetY();
        foreach ($summItems as $idx => [$label, $n, $p]) {
            $isHdr = $idx === 0;
            $pdf->SetFillColor(...($isHdr ? [15, 23, 42] : ($idx % 2 !== 0 ? [255, 255, 255] : [248, 250, 252])));
            $pdf->SetFont('Helvetica', $isHdr ? 'B' : '', 8);
            $pdf->SetTextColor($isHdr ? 255 : 15, $isHdr ? 255 : 23, $isHdr ? 255 : 42);
            $pdf->Cell(65, 5.5, $isHdr ? $enc('RESUMEN') : $enc((string)$label), 1, 0, 'L', true);
            $pdf->Cell(12, 5.5, (string) $n, 1, 0, 'C', true);
            $pdf->Cell(12, 5.5, $p . '%',   1, 0, 'C', true);
            $pdf->Ln();
        }

        // Fecha a la derecha (alineada con la tabla de resumen)
        $dateText = $enc('Fecha: ' . Carbon::parse($data['fecha_informe'])->format('d/m/Y'));
        $dateW    = $pdf->GetStringWidth($dateText) + 4;
        $pdf->SetXY($pdf->GetPageWidth() - 18 - $dateW, $summY);
        $pdf->SetFont('Helvetica', 'B', 8);
        $pdf->SetTextColor(15, 23, 42);
        $pdf->Cell($dateW, 5.5, $dateText, 0, 0, 'R');

    }

    // ─────────────────────────────────────────────────────────────────────────
    // PÁGINA 3: CONTROL DE ASISTENCIA
    // ─────────────────────────────────────────────────────────────────────────

    private function buildAttendancePage(FpdfInforme $pdf, callable $enc, float $pw, array $data, array $attPivot): void
    {
        $sessions = $attPivot['sessions'];
        $rows     = $attPivot['rows'];
        $numSess  = $sessions->count();
        $rowH     = 6;

        // Título
        $pdf->SetFont('Helvetica', 'BU', 11);
        $pdf->SetTextColor(15, 23, 42);
        $pdf->Cell($pw, 7, $enc('CONTROL DE ASISTENCIA'), 0, 1, 'C');
        $pdf->Ln(4);

        // Bloque info
        $this->drawCourseInfoBlock($pdf, $enc, $pw, $data, mb_strtoupper($data['de_nombre'], 'UTF-8'));
        $pdf->Ln(5);

        // Tabla de asistencia
        $wN    = 8;
        $wSess = 8;
        $wName = $pw - $wN - ($numSess * $wSess);

        // Cabecera fila 1: N° + Nombre + rango de fechas
        $pdf->SetLineWidth(0.3);
        $pdf->SetFont('Helvetica', 'B', 7.5);
        $pdf->SetFillColor(15, 23, 42);
        $pdf->SetDrawColor(15, 23, 42);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->Cell($wN,    $rowH, $enc('N°'),               1, 0, 'C', true);
        $pdf->Cell($wName, $rowH, $enc(' APELLIDOS Y NOMBRES'), 1, 0, 'L', true);
        if ($numSess > 0) {
            $pdf->SetFillColor(15, 23, 42);
            $pdf->Cell($numSess * $wSess, $rowH, $enc($attPivot['rangeLabel']), 1, 1, 'C', true);
        } else {
            $pdf->Ln();
        }

        // Cabecera fila 2: días
        $pdf->SetFillColor(15, 23, 42);
        $pdf->SetDrawColor(15, 23, 42);
        $pdf->Cell($wN,    5, '', 1, 0, 'C', true);
        $pdf->Cell($wName, 5, '', 1, 0, 'C', true);
        $pdf->SetFillColor(0, 176, 202);
        $pdf->SetDrawColor(0, 154, 178);
        foreach ($sessions as $sess) {
            $pdf->Cell($wSess, 5, (string) Carbon::parse($sess->date)->day, 1, 0, 'C', true);
        }
        $pdf->Ln();
        $pdf->SetLineWidth(0.2);

        // Colores por símbolo
        $symColors = ['A' => [34, 120, 0], 'F' => [185, 30, 30], 'T' => [180, 100, 0], 'FJ' => [146, 94, 0]];

        foreach ($rows as $i => $row) {
            $pdf->SetFillColor(...($i % 2 !== 0 ? [248, 250, 252] : [255, 255, 255]));
            $pdf->SetDrawColor(226, 232, 240);

            $pdf->SetFont('Helvetica', 'B', 7.5);
            $pdf->SetTextColor(148, 163, 184);
            $pdf->Cell($wN, $rowH, (string) $row['n'], 1, 0, 'C', true);

            $pdf->SetFont('Helvetica', 'B', 7.5);
            $pdf->SetTextColor(15, 23, 42);
            $name = $enc($row['name']);
            if ($pdf->GetStringWidth($name) > $wName - 3) {
                while ($pdf->GetStringWidth($name . '..') > $wName - 3 && strlen($name) > 0) $name = substr($name, 0, -1);
                $name .= '..';
            }
            $pdf->Cell($wName, $rowH, ' ' . $name, 1, 0, 'L', true);

            $pdf->SetFont('Helvetica', 'B', 8);
            foreach ($sessions as $sess) {
                $val = $row['data'][$sess->codassistance_session] ?? '';
                [$r, $g, $b] = $symColors[$val] ?? [15, 23, 42];
                $pdf->SetTextColor($r, $g, $b);
                $pdf->Cell($wSess, $rowH, $val, 1, 0, 'C', true);
            }
            $pdf->Ln();
        }

        // Leyenda
        $pdf->Ln(3);
        $pdf->SetFont('Helvetica', '', 8);
        $pdf->SetTextColor(60, 60, 60);
        foreach (['A = Asistió.', 'F = No Asistió.', 'FJ= Falta Justificada.'] as $legend) {
            $pdf->Cell(0, 4.5, $enc($legend), 0, 1, 'L');
        }

        // Fecha + firma
        $dateText = $enc('Fecha: ' . Carbon::parse($data['fecha_informe'])->format('d/m/Y'));
        $dateW    = $pdf->GetStringWidth($dateText) + 4;
        $pdf->SetXY($pdf->GetPageWidth() - 15 - $dateW, $pdf->GetY() - 13.5);
        $pdf->SetFont('Helvetica', 'B', 8);
        $pdf->SetTextColor(15, 23, 42);
        $pdf->Cell($dateW, 5, $dateText, 0, 0, 'R');

    }

    // ─────────────────────────────────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    // ─────────────────────────────────────────────────────────────────────────
    // PÁGINA 4: EVIDENCIAS DE SESIONES DESARROLLADAS
    // ─────────────────────────────────────────────────────────────────────────

    private function buildEvidenciasPage(FpdfInforme $pdf, callable $enc, float $pw, array $data): void
    {
        // Título
        $pdf->SetFont('Helvetica', 'BU', 11);
        $pdf->SetTextColor(15, 23, 42);
        $pdf->Cell($pw, 7, $enc('EVIDENCIAS DE SESIONES DESARROLLADAS'), 0, 1, 'C');
        $pdf->Ln(4);

        // Bloque info del curso
        $this->drawCourseInfoBlock($pdf, $enc, $pw, $data, mb_strtoupper($data['de_nombre'], 'UTF-8'));
        $pdf->Ln(5);

        // ── Grid de fotos ────────────────────────────────────────────────────
        $evidImgs = $data['evid_imgs'] ?? [];
        $cols     = 2;
        $gapH     = 5.0;  // espacio horizontal entre columnas
        $gapV     = 4.0;  // espacio vertical entre filas
        $cellW    = ($pw - $gapH * ($cols - 1)) / $cols;
        $maxCellH = 62.0; // alto máximo por celda

        $col      = 0;
        $rowY     = $pdf->GetY();
        $rowH     = 0.0; // alto real de la fila actual

        foreach ($evidImgs as $imgPath) {
            if (!file_exists($imgPath)) continue;

            $size = @getimagesize($imgPath);
            if (!$size || $size[0] === 0) continue;

            // Escalar manteniendo proporción dentro de cellW × maxCellH
            $ratioW = $cellW   / $size[0];
            $ratioH = $maxCellH / $size[1];
            $ratio  = min($ratioW, $ratioH);
            $rW     = round($size[0] * $ratio, 2);
            $rH     = round($size[1] * $ratio, 2);

            // Celda X según columna
            $cellX = 15 + $col * ($cellW + $gapH);

            // Borde gris claro
            $pdf->SetDrawColor(200, 210, 220);
            $pdf->SetLineWidth(0.2);
            $pdf->Rect($cellX, $rowY, $cellW, $rH + 2);

            // Imagen centrada horizontalmente en la celda
            $imgX = $cellX + ($cellW - $rW) / 2;
            $pdf->Image($imgPath, $imgX, $rowY + 1, $rW, 0);

            // Actualizar alto de fila
            $rowH = max($rowH, $rH + 2);

            $col++;
            if ($col >= $cols) {
                $col  = 0;
                $rowY = $rowY + $rowH + $gapV;
                $rowH = 0.0;
                $pdf->SetY($rowY);
            }
        }

        // Si quedó foto suelta en la última fila, avanzar Y
        if ($col > 0) {
            $pdf->SetY($rowY + $rowH + $gapV);
        }

        $pdf->Ln(6);
    }

    private function drawCourseInfoBlock(FpdfInforme $pdf, callable $enc, float $pw, array $data, string $docente): void
    {
        $lw = 20;
        $cw    = 6;
        $vw    = $pw - $lw - $cw;

        $printRow = function(string $label, string $value) use ($pdf, $enc, $lw, $cw, $vw) {
            $pdf->SetFont('Helvetica', 'B', 9);
            $pdf->SetTextColor(15, 23, 42);
            $pdf->Cell($lw, 6, $enc($label), 0, 0, 'L');
            $pdf->Cell($cw, 6, ':', 0, 0, 'C');
            $pdf->SetFont('Helvetica', '', 9);
            $pdf->Cell($vw, 6, $enc($value), 0, 1, 'L');
        };

        $fIni = Carbon::parse($data['fecha_inicio'])->format('d/m/Y');
        $fFin = Carbon::parse($data['fecha_fin'])->format('d/m/Y');

        $printRow('CURSO',   mb_strtoupper($data['courseInfo']->name ?? '', 'UTF-8'));
        $printRow('HORARIO', mb_strtoupper($data['horario'] ?? '', 'UTF-8'));
        $printRow('FECHAS',  $fIni . ' al ' . $fFin);
        $printRow('DOCENTE', $docente);

        $pdf->drawSeparatorLine();
    }

}
