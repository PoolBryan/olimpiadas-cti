<?php

namespace App\Http\Controllers;

use App\Exports\NoteReportExport;
use App\Models\System\Course;
use App\Models\System\CourseModule;
use App\Models\System\Enrollment;
use App\Models\System\StudentNote;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class NoteReportController extends Controller
{
    protected array $extend;

    public function __construct()
    {
        $this->extend = [
            'title'       => 'Reporte de Notas',
            'title_form'  => 'Reporte',
            'controller'  => 'note_report',
            'view'        => 'list',
            'totalRecord' => StudentNote::count(),
        ];
    }

    public function index()
    {
        return view('note_report.list', [
            'extend'  => $this->extend,
            'courses' => Course::where('status', 'A')->orderBy('name')->get(),
        ]);
    }

    public function records(Request $request, int $from, int $to, $keyword = null)
    {
        $query = StudentNote::with(['enrollment.student.person', 'module.course'])
            ->orderByDesc('codnote');

        if (!empty($keyword) && $keyword !== 'null') {
            $query->whereHas('enrollment.student.person', fn($p) => $p
                ->where('firstname',        'ILIKE', "%{$keyword}%")
                ->orWhere('lastname_father', 'ILIKE', "%{$keyword}%")
                ->orWhere('lastname_mom',    'ILIKE', "%{$keyword}%")
                ->orWhere('identify_number', 'ILIKE', "%{$keyword}%")
            );
        }

        $courseId = $request->get('codcourse');
        if ($courseId) {
            $query->whereHas('module', fn($q) => $q->where('codcourse', $courseId));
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

    public function exportPdf(Request $request)
    {
        $courseId = $request->get('codcourse');
        if (!$courseId) {
            return back()->withErrors(['message' => 'Selecciona un curso para exportar.']);
        }

        $pivot    = $this->buildPivotData($courseId);
        $pdfData  = $this->buildFpdf($pivot);
        $code     = $pivot['courseInfo']->code ?? 'RPT';
        $filename = 'Notas_' . $code . '_' . now()->format('Ymd') . '.pdf';

        return response($pdfData, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function exportExcel(Request $request)
    {
        $courseId = $request->get('codcourse');
        if (!$courseId) {
            return back()->withErrors(['message' => 'Selecciona un curso para exportar.']);
        }

        $pivot    = $this->buildPivotData($courseId);
        $code     = $pivot['courseInfo']->code ?? 'RPT';
        $filename = 'Notas_' . $code . '_' . now()->format('Ymd') . '.xlsx';

        return Excel::download(new NoteReportExport($pivot), $filename);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PIVOT DATA
    // ─────────────────────────────────────────────────────────────────────────

    private function buildPivotData(string $courseId): array
    {
        $courseInfo = Course::findOrFail($courseId);

        $modules = CourseModule::where('codcourse', $courseId)
            ->where('status', 'A')
            ->orderBy('order')
            ->get();

        $moduleIds = $modules->pluck('codcourse_module');

        $enrollments = Enrollment::with('student.person')
            ->where('codcourse', $courseId)
            ->where('status', 'A')
            ->get()
            ->sortBy(fn($e) =>
                ($e->student->person->lastname_father ?? '') .
                ($e->student->person->lastname_mom    ?? '')
            );

        $notes = StudentNote::whereIn('codenrollment', $enrollments->pluck('codenrollment'))
            ->whereIn('codcourse_module', $moduleIds)
            ->get()
            ->groupBy('codenrollment');

        $rows          = [];
        $approvedCount = 0;
        $noEvalCount   = 0;

        foreach ($enrollments->values() as $i => $enrollment) {
            $person      = $enrollment->student->person;
            $enrollNotes = $notes->get($enrollment->codenrollment, collect())
                ->keyBy('codcourse_module');

            $scoreData  = [];
            $scoreSum   = 0;
            $scoreCount = 0;

            foreach ($modules as $mod) {
                $note  = $enrollNotes->get($mod->codcourse_module);
                $score = $note?->score;
                $scoreData[$mod->codcourse_module] = $score;

                if ($score !== null) {
                    $scoreSum  += (float) $score;
                    $scoreCount++;
                }
            }

            if ($scoreCount === 0) {
                $noEvalCount++;
            } elseif (($scoreSum / $scoreCount) >= 14) {
                $approvedCount++;
            }

            $rows[] = [
                'n'    => $i + 1,
                'dni'  => $person->identify_number ?? '',
                'name' => trim(
                    ($person->lastname_father ?? '') . ' ' .
                    ($person->lastname_mom    ?? '') . ' ' .
                    ($person->firstname       ?? '')
                ),
                'scores' => $scoreData,
            ];
        }

        return [
            'rows'          => $rows,
            'modules'       => $modules,
            'courseInfo'    => $courseInfo,
            'totalStudents' => $enrollments->count(),
            'approvedCount' => $approvedCount,
            'noEvalCount'   => $noEvalCount,
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PDF CON FPDF
    // ─────────────────────────────────────────────────────────────────────────

    private function buildFpdf(array $data): string
    {
        $modules = $data['modules'];
        $rows    = $data['rows'];
        $numMod  = $modules->count();
        $orient  = $numMod > 10 ? 'L' : 'P';

        $pdf = new \FPDF($orient, 'mm', 'A4');
        $pdf->SetAutoPageBreak(true, 12);
        $pdf->SetMargins(10, 10, 10);
        $pdf->AddPage();
        $pdf->SetLineWidth(0.2);

        $enc = fn(string $s): string => mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        $pw  = $pdf->GetPageWidth() - 20;

        // ── TÍTULO ──────────────────────────────────────────────────────────
        $pdf->SetFont('Helvetica', 'B', 13);
        $pdf->SetTextColor(15, 23, 42);
        $pdf->Cell($pw, 7, $enc('REPORTE DE NOTAS'), 0, 1, 'C');
        $pdf->Ln(2);

        // ── FICHA CURSO ─────────────────────────────────────────────────────
        $bandY = $pdf->GetY();
        $pdf->SetFillColor(240, 250, 252);
        $pdf->SetDrawColor(165, 220, 232);
        $pdf->Rect(10, $bandY, $pw, 13, 'DF');

        $pdf->SetXY(14, $bandY + 2.5);
        $pdf->SetFont('Helvetica', '', 6);
        $pdf->SetTextColor(0, 144, 176);
        $pdf->Cell(0, 3, $enc('CURSO'), 0, 2);

        $pdf->SetX(14);
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->SetTextColor(15, 23, 42);
        $pdf->Cell($pw - 36, 5, $enc(mb_strtoupper($data['courseInfo']->name ?? '—', 'UTF-8')), 0, 0, 'L');

        $badgeW = 22;
        $badgeX = 10 + $pw - $badgeW - 1;
        $pdf->SetFillColor(224, 245, 249);
        $pdf->SetDrawColor(165, 220, 232);
        $pdf->Rect($badgeX, $bandY + 2, $badgeW, 9, 'DF');
        $pdf->SetXY($badgeX, $bandY + 2.5);
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->SetTextColor(0, 176, 202);
        $pdf->Cell($badgeW, 4, (string) $data['totalStudents'], 0, 2, 'C');
        $pdf->SetX($badgeX);
        $pdf->SetFont('Helvetica', '', 5.5);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->Cell($badgeW, 3, $enc('ESTUDIANTES'), 0, 0, 'C');

        $pdf->SetY($bandY + 15);

        // ── TABLA ───────────────────────────────────────────────────────────
        $wN    = 8;
        $wDni  = 26;
        $wMod  = max(14, min(22, ($pw - $wN - $wDni) / max($numMod, 1)));
        $wName = $pw - $wN - $wDni - ($numMod * $wMod);
        $rowH  = 6;

        // Cabecera
        $pdf->SetLineWidth(0.3);
        $pdf->SetFont('Helvetica', 'B', 7.5);
        $pdf->SetFillColor(15, 23, 42);
        $pdf->SetDrawColor(15, 23, 42);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->Cell($wN,    $rowH, $enc('N°'), 1, 0, 'C', true);
        $pdf->Cell($wDni,  $rowH, 'DNI',      1, 0, 'C', true);
        $pdf->Cell($wName, $rowH, $enc(' APELLIDOS Y NOMBRES'), 1, 0, 'L', true);

        $pdf->SetFillColor(0, 176, 202);
        $pdf->SetDrawColor(0, 154, 178);
        foreach ($modules as $mod) {
            $modName = $enc(mb_strtoupper($mod->name, 'UTF-8'));
            // Truncar nombre del módulo si no cabe
            while ($pdf->GetStringWidth($modName) > $wMod - 1 && strlen($modName) > 0) {
                $modName = substr($modName, 0, -1);
            }
            $pdf->Cell($wMod, $rowH, $modName, 1, 0, 'C', true);
        }
        $pdf->Ln();
        $pdf->SetLineWidth(0.2);

        // Filas de datos
        foreach ($rows as $i => $row) {
            $pdf->SetFillColor(...($i % 2 !== 0 ? [248, 250, 252] : [255, 255, 255]));
            $pdf->SetDrawColor(226, 232, 240);

            $pdf->SetFont('Helvetica', 'B', 7.5);
            $pdf->SetTextColor(148, 163, 184);
            $pdf->Cell($wN, $rowH, (string) $row['n'], 1, 0, 'C', true);

            $pdf->SetFont('Helvetica', '', 7.5);
            $pdf->SetTextColor(100, 116, 139);
            $pdf->Cell($wDni, $rowH, $enc($row['dni']), 1, 0, 'C', true);

            $pdf->SetFont('Helvetica', 'B', 7.5);
            $pdf->SetTextColor(15, 23, 42);
            $name = $enc($row['name']);
            if ($pdf->GetStringWidth($name) > $wName - 3) {
                while ($pdf->GetStringWidth($name . '..') > $wName - 3 && strlen($name) > 0) {
                    $name = substr($name, 0, -1);
                }
                $name .= '..';
            }
            $pdf->Cell($wName, $rowH, ' ' . $name, 1, 0, 'L', true);

            $pdf->SetFont('Helvetica', 'B', 8);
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

        // ── RESUMEN ─────────────────────────────────────────────────────────
        $pdf->Ln(4);
        $total    = $data['totalStudents'];
        $approved = $data['approvedCount'];
        $noEval   = $data['noEvalCount'];
        $pct      = fn($n) => $total > 0 ? round($n * 100 / $total) : 0;

        $pdf->SetFont('Helvetica', 'B', 8);
        $pdf->SetTextColor(15, 23, 42);
        $pdf->Cell($pw, 5, $enc('RESUMEN'), 0, 1, 'L');

        $summaryItems = [
            [$enc('Alumnos Matriculados'),  $total,    $pct($total)],
            [$enc('Alumnos Aprobados'),     $approved, $pct($approved)],
            [$enc('Alumnos No Evaluados'),  $noEval,   $pct($noEval)],
        ];

        $pdf->SetFont('Helvetica', '', 7.5);
        $pdf->SetDrawColor(226, 232, 240);

        foreach ($summaryItems as $idx => [$label, $n, $p]) {
            $pdf->SetFillColor(...($idx % 2 === 0 ? [248, 250, 252] : [255, 255, 255]));
            $pdf->Cell(80, 5, $label, 1, 0, 'L', true);
            $pdf->Cell(15, 5, (string) $n, 1, 0, 'C', true);
            $pdf->Cell(15, 5, $p . '%',   1, 0, 'C', true);
            $pdf->Ln();
        }

        // ── PIE ─────────────────────────────────────────────────────────────
        $pdf->Ln(3);
        $pdf->SetFont('Helvetica', '', 7.5);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->Cell(0, 5, $enc('N.E. = No Evaluado     |     Aprobado ≥ 14'), 0, 1, 'L');

        $dateText = $enc('Fecha: ' . now()->format('d/m/Y'));
        $dateW    = $pdf->GetStringWidth($dateText) + 2;
        $pdf->SetXY(10 + $pw - $dateW, $pdf->GetY() - 5);
        $pdf->Cell($dateW, 5, $dateText, 0, 0, 'R');

        return (string) $pdf->Output('S');
    }
}
