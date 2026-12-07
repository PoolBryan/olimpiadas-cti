<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class NoteReportExport implements FromArray, WithTitle, WithEvents
{
    const DARK      = 'FF0F172A';
    const CYAN      = 'FF00B0CA';
    const CYAN_DARK = 'FF009AB2';
    const CYAN_BAND = 'FFF0FAFC';
    const WHITE     = 'FFFFFFFF';
    const GRAY_BG   = 'FFF8FAFC';
    const GRAY_LINE = 'FFE2E8F0';
    const GRAY_TEXT = 'FF64748B';

    // Aprobado (≥11): fondo verde claro / texto verde
    const PASS_BG = 'FFD1FAE5';  const PASS_FG = 'FF227800';
    // Reprobado (<11): fondo rojo claro / texto rojo
    const FAIL_BG = 'FFFEE2E2';  const FAIL_FG = 'FFB91E1E';
    // No evaluado
    const NE_BG   = 'FFF1F5F9';  const NE_FG   = 'FF94A3B8';

    private array $pivotData;

    public function __construct(array $pivotData)
    {
        $this->pivotData = $pivotData;
    }

    public function title(): string { return 'Notas'; }
    public function array(): array  { return []; }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => fn(AfterSheet $e) => $this->buildSheet($e->sheet->getDelegate()),
        ];
    }

    private function buildSheet(Worksheet $sheet): void
    {
        $rows    = $this->pivotData['rows'];
        $modules = $this->pivotData['modules'];
        $course  = $this->pivotData['courseInfo'];
        $total   = $this->pivotData['totalStudents'];
        $numMod  = $modules->count();

        // Col 1=N°, Col 2=DNI, Col 3=Nombre, Col 4..N=módulos
        $numFixed  = 3;
        $totalCols = $numFixed + $numMod;
        $lastLtr   = Coordinate::stringFromColumnIndex($totalCols);

        // ── Anchos ───────────────────────────────────────────────────────────
        $sheet->getColumnDimensionByColumn(1)->setWidth(5);
        $sheet->getColumnDimensionByColumn(2)->setWidth(14);
        $sheet->getColumnDimensionByColumn(3)->setWidth(36);
        for ($c = $numFixed + 1; $c <= $totalCols; $c++) {
            $sheet->getColumnDimensionByColumn($c)->setWidth(14);
        }

        // ── Título ───────────────────────────────────────────────────────────
        $sheet->setCellValue('A1', 'REPORTE DE NOTAS');
        $sheet->mergeCells("A1:{$lastLtr}1");
        $sheet->getStyle("A1:{$lastLtr}1")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'name' => 'Arial', 'color' => ['argb' => self::DARK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        // ── Info del curso ────────────────────────────────────────────────────
        $infoRows = [
            ['CURSO',       ($course->code ?? '') . ' — ' . ($course->name ?? '')],
            ['ESTUDIANTES', (string) $total],
        ];
        $row = 2;
        foreach ($infoRows as [$label, $val]) {
            $sheet->setCellValue("A{$row}", $label . ':');
            $sheet->setCellValue("B{$row}", $val);
            $sheet->mergeCells("B{$row}:{$lastLtr}{$row}");
            $sheet->getStyle("A{$row}:{$lastLtr}{$row}")->applyFromArray([
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::CYAN_BAND]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFA5DCE8']]],
            ]);
            $sheet->getStyle("A{$row}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 8.5, 'name' => 'Arial', 'color' => ['argb' => 'FF0090B0']],
            ]);
            $sheet->getStyle("B{$row}")->applyFromArray([
                'font' => ['size' => 9, 'name' => 'Arial', 'color' => ['argb' => self::DARK]],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(13);
            $row++;
        }

        // ── Cabecera tabla ────────────────────────────────────────────────────
        $hdrRow = $row;
        $sheet->setCellValue("A{$hdrRow}", 'N°');
        $sheet->setCellValue("B{$hdrRow}", 'DNI');
        $sheet->setCellValue("C{$hdrRow}", 'APELLIDOS Y NOMBRES');

        $col = $numFixed + 1;
        foreach ($modules as $mod) {
            $sheet->setCellValue([$col, $hdrRow], strtoupper($mod->name));
            $col++;
        }

        $sheet->getStyle("A{$hdrRow}:C{$hdrRow}")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9, 'name' => 'Arial', 'color' => ['argb' => self::WHITE]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::DARK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("C{$hdrRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        $modHdrRange = Coordinate::stringFromColumnIndex($numFixed + 1) . $hdrRow . ':' . $lastLtr . $hdrRow;
        $sheet->getStyle($modHdrRange)->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9, 'name' => 'Arial', 'color' => ['argb' => self::WHITE]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::CYAN]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::CYAN_DARK]]],
        ]);
        $sheet->getRowDimension($hdrRow)->setRowHeight(18);
        $row++;

        // ── Filas de datos ────────────────────────────────────────────────────
        $startRow = $row;
        foreach ($rows as $i => $rowData) {
            $r      = $startRow + $i;
            $isEven = ($i % 2 !== 0);

            $sheet->setCellValue("A{$r}", $rowData['n']);
            $sheet->setCellValue("B{$r}", $rowData['dni'] ?? '');
            $sheet->setCellValue("C{$r}", $rowData['name']);

            $sheet->getStyle("A{$r}:{$lastLtr}{$r}")->applyFromArray([
                'font'      => ['size' => 9, 'name' => 'Arial', 'color' => ['argb' => self::DARK]],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $isEven ? self::GRAY_BG : self::WHITE]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::GRAY_LINE]]],
            ]);
            $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$r}")->applyFromArray([
                'font'      => ['size' => 9, 'name' => 'Arial', 'color' => ['argb' => self::GRAY_TEXT]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);

            $col = $numFixed + 1;
            foreach ($modules as $mod) {
                $score  = $rowData['scores'][$mod->codcourse_module] ?? null;
                $colLtr = Coordinate::stringFromColumnIndex($col);

                if ($score === null) {
                    $sheet->setCellValue([$col, $r], 'N.E.');
                    $sheet->getStyle("{$colLtr}{$r}")->applyFromArray([
                        'font'      => ['italic' => true, 'size' => 8.5, 'color' => ['argb' => self::NE_FG]],
                        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::NE_BG]],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    ]);
                } else {
                    $s = (float) $score;
                    $sheet->setCellValue([$col, $r], $s);
                    [$bg, $fg] = $s >= 14
                        ? [self::PASS_BG, self::PASS_FG]
                        : [self::FAIL_BG, self::FAIL_FG];
                    $sheet->getStyle("{$colLtr}{$r}")->applyFromArray([
                        'font'      => ['bold' => true, 'size' => 9, 'color' => ['argb' => $fg]],
                        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bg]],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    ]);
                }
                $col++;
            }

            $sheet->getRowDimension($r)->setRowHeight(14);
        }

        // ── Borde externo ─────────────────────────────────────────────────────
        $lastDataRow = $startRow + count($rows) - 1;
        if ($lastDataRow >= $startRow) {
            $sheet->getStyle("A{$hdrRow}:{$lastLtr}{$lastDataRow}")->applyFromArray([
                'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => self::CYAN]]],
            ]);
        }

        // ── Resumen ───────────────────────────────────────────────────────────
        $summRow   = $lastDataRow + 2;
        $total     = $this->pivotData['totalStudents'];
        $approved  = $this->pivotData['approvedCount'];
        $noEval    = $this->pivotData['noEvalCount'];
        $pct       = fn($n) => $total > 0 ? round($n * 100 / $total) : 0;

        $summItems = [
            ['Alumnos Matriculados',  $total,    $pct($total)],
            ['Alumnos Aprobados',     $approved, $pct($approved)],
            ['Alumnos No Evaluados',  $noEval,   $pct($noEval)],
        ];

        foreach ($summItems as $idx => [$label, $n, $p]) {
            $r = $summRow + $idx;
            $sheet->setCellValue("A{$r}", $label);
            $sheet->setCellValue("B{$r}", $n);
            $sheet->setCellValue("C{$r}", $p . '%');
            $sheet->mergeCells("A{$r}:A{$r}");

            $sheet->getStyle("A{$r}")->applyFromArray([
                'font'      => ['size' => 8.5, 'name' => 'Arial', 'color' => ['argb' => self::DARK]],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $idx % 2 === 0 ? self::GRAY_BG : self::WHITE]],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::GRAY_LINE]]],
            ]);
            $sheet->getStyle("B{$r}:C{$r}")->applyFromArray([
                'font'      => ['bold' => true, 'size' => 8.5, 'name' => 'Arial', 'color' => ['argb' => self::DARK]],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $idx % 2 === 0 ? self::GRAY_BG : self::WHITE]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::GRAY_LINE]]],
            ]);
            $sheet->getRowDimension($r)->setRowHeight(13);
        }

        // N.E. note
        $neRow = $summRow + count($summItems) + 1;
        $sheet->setCellValue("A{$neRow}", 'N.E. = No Evaluado   |   Aprobado ≥ 14');
        $sheet->getStyle("A{$neRow}")->applyFromArray([
            'font' => ['italic' => true, 'size' => 8, 'name' => 'Arial', 'color' => ['argb' => self::GRAY_TEXT]],
        ]);

        // ── Congelar ──────────────────────────────────────────────────────────
        $sheet->freezePane(Coordinate::stringFromColumnIndex($numFixed + 1) . $startRow);
    }
}
