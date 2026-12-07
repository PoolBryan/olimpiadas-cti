<?php

namespace App\Http\Controllers;

use App\Exports\AssistanceReportExport;
use App\Models\System\Assistance;
use App\Models\System\AssistanceSession;
use App\Models\System\Course;
use App\Models\System\Enrollment;
use App\Models\System\Student;
use App\Models\System\UserCourse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class AssistanceReportController extends Controller
{
    protected array $extend;

    private const MONTHS_ES = [
        '01' => 'ENERO',   '02' => 'FEBRERO',  '03' => 'MARZO',
        '04' => 'ABRIL',   '05' => 'MAYO',      '06' => 'JUNIO',
        '07' => 'JULIO',   '08' => 'AGOSTO',    '09' => 'SEPTIEMBRE',
        '10' => 'OCTUBRE', '11' => 'NOVIEMBRE', '12' => 'DICIEMBRE',
    ];

    // Mapeo de status a símbolo del documento formal
    private const SYMBOLS = [
        'present' => 'P',
        'absent'  => 'A',
        'late'    => 'T',
        'justify' => 'J',
    ];

    public function __construct()
    {
        $this->middleware('module.permission:listar')->only('index');

        $this->extend = [
            'title'       => 'Reportes de Asistencia',
            'title_form'  => 'Reporte',
            'controller'  => 'assistance_report',
            'view'        => 'list',
            'totalRecord' => Assistance::count(),
        ];
    }

    public function index()
    {
        return view('assistance_report.list', [
            'extend'  => $this->extend,
            'courses' => Course::where('status', 'A')->orderBy('name')->get(),
        ]);
    }

    public function records(Request $request, int $from, int $to, $keyword = null)
    {
        $query = Assistance::with(['student.person', 'assistance_session.course'])
            // Solo estudiantes no eliminados
            ->whereHas('student')
            // Solo estudiantes con matrícula activa en el curso de la sesión
            ->whereExists(function ($q) {
                $q->selectRaw('1')
                    ->from('system.enrollment as e')
                    ->join('system.assistance_session as ses', 'ses.codcourse', '=', 'e.codcourse')
                    ->whereColumn('e.codstudent', 'system.assistance.codstudent')
                    ->whereColumn('ses.codassistance_session', 'system.assistance.codassistance_session')
                    ->where('e.status', 'A')
                    ->whereNull('e.deleted_at');
            })
            ->orderByDesc('codassistance');

        if (!empty($keyword) && $keyword !== 'null') {
            $query->whereHas(
                'student.person',
                fn($p) => $p
                    ->where('firstname',        'ILIKE', "%{$keyword}%")
                    ->orWhere('lastname_father', 'ILIKE', "%{$keyword}%")
                    ->orWhere('lastname_mom',    'ILIKE', "%{$keyword}%")
                    ->orWhere('identify_number', 'ILIKE', "%{$keyword}%")
            );
        }

        $courseId = $request->get('codcourse');
        $dateFrom = $request->get('date_from');
        $dateTo   = $request->get('date_to');
        $status   = $request->get('status');

        if ($courseId || $dateFrom || $dateTo) {
            $query->whereHas('assistance_session', function ($q) use ($courseId, $dateFrom, $dateTo) {
                if ($courseId) $q->where('codcourse', $courseId);
                if ($dateFrom) $q->whereDate('date', '>=', $dateFrom);
                if ($dateTo)   $q->whereDate('date', '<=', $dateTo);
            });
        }

        if ($status) {
            $query->where('status', $status);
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

    // ─────────────────────────────────────────────
    // EXPORT PDF — documento formal
    // ─────────────────────────────────────────────

    public function exportPdf(Request $request)
    {
        $courseId = $request->get('codcourse');
        if (!$courseId) {
            return back()->withErrors(['message' => 'Selecciona un curso para exportar.']);
        }

        $pivot    = $this->buildPivotData(
            $courseId,
            $request->get('date_from'),
            $request->get('date_to'),
            $request->get('horario', ''),
        );

        $pdfData  = $this->buildFpdf($pivot);
        $code     = $pivot['courseInfo']->code ?? 'RPT';
        $filename = 'Asistencia_' . $code . '_' . now()->format('Ymd') . '.pdf';

        return response($pdfData, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    // ─────────────────────────────────────────────
    // EXPORT EXCEL
    // ─────────────────────────────────────────────

    public function exportExcel(Request $request)
    {
        $courseId = $request->get('codcourse');
        if (!$courseId) {
            return back()->withErrors(['message' => 'Selecciona un curso para exportar.']);
        }

        $pivot    = $this->buildPivotData(
            $courseId,
            $request->get('date_from'),
            $request->get('date_to'),
            $request->get('horario', ''),
        );

        $code     = $pivot['courseInfo']->code ?? 'RPT';
        $filename = 'Asistencia_' . $code . '_' . now()->format('Ymd') . '.xlsx';

        return Excel::download(new AssistanceReportExport($pivot), $filename);
    }

    // ─────────────────────────────────────────────
    // BUILDER COMPARTIDO
    // ─────────────────────────────────────────────

    private function buildPivotData(
        string $courseId,
        ?string $dateFrom,
        ?string $dateTo,
        string $horario = ''
    ): array {
        $courseInfo = Course::findOrFail($courseId);

        // Docente asignado al curso
        $userCourse = UserCourse::where('codcourse', $courseId)
            ->with('user.person')
            ->first();

        $docentePerson = $userCourse?->user?->person;
        $docente = $docentePerson
            ? trim(
                ($docentePerson->firstname       ?? '') . ' ' .
                ($docentePerson->lastname_father ?? '') . ' ' .
                ($docentePerson->lastname_mom    ?? '')
            )
            : '';

        // Sesiones del curso en el rango, ordenadas por fecha
        $sessions = AssistanceSession::where('codcourse', $courseId)
            ->when($dateFrom, fn($q) => $q->whereDate('date', '>=', $dateFrom))
            ->when($dateTo,   fn($q) => $q->whereDate('date', '<=', $dateTo))
            ->orderBy('date')
            ->get();

        $sessionIds = $sessions->pluck('codassistance_session');

        // Solo estudiantes con matrícula activa en el curso (excluye retirados y eliminados)
        $enrolledIds = Enrollment::where('codcourse', $courseId)
            ->where('status', 'A')
            ->pluck('codstudent');

        $students = Student::with('person')
            ->whereIn('codstudent', $enrolledIds)
            ->get()
            ->sortBy(fn($s) => ($s->person->lastname_father ?? '') . ($s->person->lastname_mom ?? ''));

        // Índice de asistencias por clave "codstudent_codassistance_session"
        $attendances = Assistance::whereIn('codassistance_session', $sessionIds)
            ->get()
            ->keyBy(fn($a) => $a->codstudent . '_' . $a->codassistance_session);

        $rows = [];
        foreach ($students->values() as $idx => $student) {
            $person = $student->person;
            $name   = trim(
                ($person->lastname_father ?? '') . ' ' .
                ($person->lastname_mom    ?? '') . ' ' .
                ($person->firstname       ?? '')
            );

            $sessionData = [];
            foreach ($sessions as $session) {
                $key = $student->codstudent . '_' . $session->codassistance_session;
                $att = $attendances->get($key);
                $sessionData[$session->codassistance_session] = $att
                    ? (self::SYMBOLS[$att->status] ?? '—')
                    : '—';
            }

            $rows[] = [
                'n'    => $idx + 1,
                'name' => $name,
                'dni'  => $person->identify_number ?? '—',
                'data' => $sessionData,
            ];
        }

        $sessionsByMonth = $sessions->groupBy(fn($s) => Carbon::parse($s->date)->format('Y-m'));

        // Rango: "13 DE ENERO – 7 DE FEBRERO 2026"
        $rangeLabel = '';
        if ($sessions->isNotEmpty()) {
            $first = Carbon::parse($sessions->first()->date);
            $last  = Carbon::parse($sessions->last()->date);
            $rangeLabel = $first->day . ' DE ' . self::MONTHS_ES[$first->format('m')]
                . ' – '
                . $last->day . ' DE ' . self::MONTHS_ES[$last->format('m')] . ' ' . $last->year;
        }

        // Fechas inicio / fin formateadas
        $inicioLabel = $sessions->isNotEmpty()
            ? Carbon::parse($sessions->first()->date)->format('d/m/Y')
            : ($dateFrom ? Carbon::parse($dateFrom)->format('d/m/Y') : '');

        $finLabel = $sessions->isNotEmpty()
            ? Carbon::parse($sessions->last()->date)->format('d/m/Y')
            : ($dateTo ? Carbon::parse($dateTo)->format('d/m/Y') : '');

        return [
            'rows'            => $rows,
            'sessions'        => $sessions,
            'sessionsByMonth' => $sessionsByMonth,
            'monthsEs'        => self::MONTHS_ES,
            'courseInfo'      => $courseInfo,
            'totalStudents'   => $students->count(),
            'dateFrom'        => $dateFrom,
            'dateTo'          => $dateTo,
            'rangeLabel'      => $rangeLabel,
            'inicioLabel'     => $inicioLabel,
            'finLabel'        => $finLabel,
            'horario'         => $horario,
            'docente'         => $docente,
        ];
    }

    private function buildFpdf(array $data): string
    {
        $sessions = $data['sessions'];
        $rows     = $data['rows'];
        $numSess  = $sessions->count();
        $orient   = $numSess > 15 ? 'L' : 'P';

        $pdf = new \FPDF($orient, 'mm', 'A4');
        $pdf->SetAutoPageBreak(true, 12);
        $pdf->SetMargins(10, 10, 10);
        $pdf->AddPage();
        $pdf->SetLineWidth(0.2);

        $enc = fn(string $s): string => mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        $pw  = $pdf->GetPageWidth() - 20;

        // ── TÍTULO ──────────────────────────────────────────────
        $pdf->SetFont('Helvetica', 'B', 13);
        $pdf->SetTextColor(15, 23, 42);
        $pdf->Cell($pw, 7, $enc('CONTROL DE ASISTENCIA'), 0, 1, 'C');
        $pdf->Ln(3);

        // ── FICHA CURSO ─────────────────────────────────────────
        $bandY = $pdf->GetY();
        $bandH = 14;
        $pdf->SetFillColor(240, 250, 252);
        $pdf->SetDrawColor(165, 220, 232);
        $pdf->Rect(10, $bandY, $pw, $bandH, 'DF');

        $pdf->SetXY(14, $bandY + 2.5);
        $pdf->SetFont('Helvetica', '', 6);
        $pdf->SetTextColor(0, 144, 176);
        $pdf->Cell(0, 3, $enc('CURSO'), 0, 2);

        $pdf->SetX(14);
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->SetTextColor(15, 23, 42);
        $pdf->Cell($pw - 36, 5.5, $enc(mb_strtoupper($data['courseInfo']->name ?? '—', 'UTF-8')), 0, 0, 'L');

        // Badge estudiantes
        $badgeW = 22;
        $badgeX = 10 + $pw - $badgeW - 1;
        $badgeY = $bandY + 2;
        $pdf->SetFillColor(224, 245, 249);
        $pdf->SetDrawColor(165, 220, 232);
        $pdf->Rect($badgeX, $badgeY, $badgeW, 10, 'DF');
        $pdf->SetXY($badgeX, $badgeY + 0.5);
        $pdf->SetFont('Helvetica', 'B', 12);
        $pdf->SetTextColor(0, 176, 202);
        $pdf->Cell($badgeW, 5, (string) $data['totalStudents'], 0, 2, 'C');
        $pdf->SetX($badgeX);
        $pdf->SetFont('Helvetica', '', 5.5);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->Cell($badgeW, 3, $enc('ESTUDIANTES'), 0, 0, 'C');

        // Horario pill
        if (!empty($data['horario'])) {
            $horText = $enc(mb_strtoupper($data['horario'], 'UTF-8'));
            $pdf->SetFont('Helvetica', 'B', 7);
            $pillW = $pdf->GetStringWidth($horText) + 8;
            $pillX = $badgeX - $pillW - 3;
            $pdf->SetFillColor(0, 176, 202);
            $pdf->Rect($pillX, $bandY + 4, $pillW, 6, 'F');
            $pdf->SetXY($pillX, $bandY + 4);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->Cell($pillW, 6, $horText, 0, 0, 'C');
        }

        $pdf->SetY($bandY + $bandH + 2);

        // ── BARRA RANGO ─────────────────────────────────────────
        if (!empty($data['rangeLabel'])) {
            $pdf->SetFillColor(0, 176, 202);
            $pdf->SetDrawColor(0, 176, 202);
            $pdf->Rect(10, $pdf->GetY(), $pw, 6.5, 'F');
            $pdf->SetFont('Helvetica', 'B', 7.5);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->Cell($pw, 6.5, $enc(mb_strtoupper($data['rangeLabel'], 'UTF-8')), 0, 1, 'C');
            $pdf->Ln(2);
        }

        // ── TABLA ───────────────────────────────────────────────
        $wN    = 8;
        $wDni  = 26;
        $wSess = 8;
        $wName = $pw - $wN - $wDni - ($numSess * $wSess);
        $rowH  = 6;

        // Cabecera
        $pdf->SetLineWidth(0.3);
        $pdf->SetFont('Helvetica', 'B', 7.5);
        $pdf->SetFillColor(15, 23, 42);
        $pdf->SetDrawColor(15, 23, 42);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->Cell($wN,    $rowH, $enc('N°'),                    1, 0, 'C', true);
        $pdf->Cell($wDni,  $rowH, 'DNI',                         1, 0, 'C', true);
        $pdf->Cell($wName, $rowH, $enc(' APELLIDOS Y NOMBRES'),  1, 0, 'L', true);
        $pdf->SetFillColor(0, 176, 202);
        $pdf->SetDrawColor(0, 154, 178);
        foreach ($sessions as $sess) {
            $pdf->Cell($wSess, $rowH, (string) Carbon::parse($sess->date)->day, 1, 0, 'C', true);
        }
        $pdf->Ln();
        $pdf->SetLineWidth(0.2);

        // Filas
        $symColors = [
            'P' => [34, 120, 0],
            'A' => [185, 30, 30],
            'T' => [180, 100, 0],
            'J' => [146, 94, 0],
        ];

        foreach ($rows as $i => $row) {
            $pdf->SetFillColor(...($i % 2 !== 0 ? [248, 250, 252] : [255, 255, 255]));
            $pdf->SetDrawColor(226, 232, 240);

            $pdf->SetFont('Helvetica', 'B', 7.5);
            $pdf->SetTextColor(148, 163, 184);
            $pdf->Cell($wN, $rowH, (string) $row['n'], 1, 0, 'C', true);

            $pdf->SetFont('Helvetica', '', 7.5);
            $pdf->SetTextColor(100, 116, 139);
            $pdf->Cell($wDni, $rowH, $enc($row['dni'] ?? ''), 1, 0, 'C', true);

            $pdf->SetFont('Helvetica', 'B', 7.5);
            $pdf->SetTextColor(15, 23, 42);
            $name = $enc($row['name'] ?? '');
            if ($pdf->GetStringWidth($name) > $wName - 3) {
                while ($pdf->GetStringWidth($name . '..') > $wName - 3 && strlen($name) > 0) {
                    $name = substr($name, 0, -1);
                }
                $name .= '..';
            }
            $pdf->Cell($wName, $rowH, ' ' . $name, 1, 0, 'L', true);

            $pdf->SetFont('Helvetica', 'B', 8);
            foreach ($sessions as $sess) {
                $val = $row['data'][$sess->codassistance_session] ?? '';
                $val = ($val === '—') ? '' : $val;
                [$r, $g, $b] = $symColors[$val] ?? [15, 23, 42];
                $pdf->SetTextColor($r, $g, $b);
                $pdf->Cell($wSess, $rowH, $val, 1, 0, 'C', true);
            }
            $pdf->Ln();
        }

        if (empty($rows)) {
            $pdf->SetFont('Helvetica', 'I', 8);
            $pdf->SetFillColor(255, 255, 255);
            $pdf->SetDrawColor(226, 232, 240);
            $pdf->SetTextColor(148, 163, 184);
            $pdf->Cell($pw, $rowH, $enc('Sin registros para los filtros seleccionados'), 1, 1, 'C', true);
        }

        // ── PIE ─────────────────────────────────────────────────
        $pdf->Ln(3);
        $footerY    = $pdf->GetY();
        $legendItems = [
            ['P', 'Presente',    [34, 120, 0]],
            ['A', 'Ausente',     [185, 30, 30]],
            ['T', 'Tardanza',    [180, 100, 0]],
            ['J', 'Justificado', [146, 94, 0]],
        ];

        // Leyenda como tabla de 2 columnas: símbolo | descripción
        $lRowH = 4.5;
        $lWsym = 8;
        $lWlbl = 28;
        $lY    = $footerY;
        $pdf->SetDrawColor(226, 232, 240);
        foreach ($legendItems as [$sym, $label, $color]) {
            [$r, $g, $b] = $color;
            $pdf->SetXY(10, $lY);
            $pdf->SetFont('Helvetica', 'B', 7.5);
            $pdf->SetTextColor($r, $g, $b);
            $pdf->Cell($lWsym, $lRowH, $sym, 1, 0, 'C');
            $pdf->SetFont('Helvetica', '', 7);
            $pdf->SetTextColor(71, 85, 105);
            $pdf->Cell($lWlbl, $lRowH, ' ' . $enc($label), 1, 0, 'L');
            $lY += $lRowH;
        }

        $dateText = $enc('Fecha: ' . now()->format('d/m/Y'));
        $dateW    = $pdf->GetStringWidth($dateText) + 2;
        $pdf->SetFont('Helvetica', 'B', 7.5);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->SetXY(10 + $pw - $dateW, $footerY + (count($legendItems) * $lRowH / 2) - 2.5);
        $pdf->Cell($dateW, 5, $dateText, 0, 0, 'R');

        return (string) $pdf->Output('S');
    }
}
