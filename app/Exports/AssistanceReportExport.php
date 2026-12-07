<?php

namespace App\Exports;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AssistanceReportExport implements FromArray, WithTitle, WithEvents
{
    // ── Paleta igual que el PDF ──────────────────────────────────────────────
    const DARK      = 'FF0F172A';
    const CYAN      = 'FF00B0CA';
    const CYAN_DARK = 'FF009AB2';
    const CYAN_BG   = 'FFE0F5F9';
    const CYAN_BAND = 'FFF0FAFC';
    const WHITE     = 'FFFFFFFF';
    const GRAY_BG   = 'FFF8FAFC';
    const GRAY_LINE = 'FFE2E8F0';
    const GRAY_TEXT = 'FF64748B';

    const COLOR_P = 'FFD1FAE5';  const TEXT_P = 'FF227800';
    const COLOR_A = 'FFFEE2E2';  const TEXT_A = 'FFB91E1E';
    const COLOR_T = 'FFFEF3C7';  const TEXT_T = 'FFB46400';
    const COLOR_J = 'FFE0E7FF';  const TEXT_J = 'FF925E00';

    private array $pivotData;

    public function __construct(array $pivotData)
    {
        $this->pivotData = $pivotData;
    }

    public function title(): string { return 'Asistencia'; }
    public function array(): array  { return []; }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => fn(AfterSheet $e) => $this->buildSheet($e->sheet->getDelegate()),
        ];
    }

    private function buildSheet(Worksheet $sheet): void
    {
        $rows       = $this->pivotData['rows'];
        $sessions   = $this->pivotData['sessions'];
        $byMonth    = $this->pivotData['sessionsByMonth'];
        $course     = $this->pivotData['courseInfo'];
        $total      = $this->pivotData['totalStudents'];
        $rangeLabel = $this->pivotData['rangeLabel']    ?? '';
        $monthsEs   = $this->pivotData['monthsEs'];
        $horario    = $this->pivotData['horario']       ?? '';
        $docente    = $this->pivotData['docente']       ?? '';

        // Col 1 = N°,  Col 2 = DNI,  Col 3 = Nombre,  Col 4+ = fechas
        $numFixed  = 3;
        $numDate   = $sessions->count();
        $totalCols = $numFixed + $numDate;
        $lastLtr   = Coordinate::stringFromColumnIndex($totalCols);

        // ── Anchos ───────────────────────────────────────────────────────────
        $sheet->getColumnDimensionByColumn(1)->setWidth(5);
        $sheet->getColumnDimensionByColumn(2)->setWidth(14);
        $sheet->getColumnDimensionByColumn(3)->setWidth(36);
        for ($c = $numFixed + 1; $c <= $totalCols; $c++) {
            $sheet->getColumnDimensionByColumn($c)->setWidth(5);
        }

        // ── Fila 1: TÍTULO ───────────────────────────────────────────────────
        $sheet->setCellValue('A1', 'CONTROL DE ASISTENCIA');
        $sheet->mergeCells("A1:{$lastLtr}1");
        $sheet->getStyle("A1:{$lastLtr}1")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'name' => 'Arial', 'color' => ['argb' => self::DARK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        // ── Filas info (fondo CYAN_BAND) ─────────────────────────────────────
        $infoRows = [
            ['CURSO',       ($course->code ?? '') . ' — ' . ($course->name ?? '')],
            ['HORARIO',     $horario],
            ['DOCENTE',     $docente ? strtoupper($docente) : ''],
            ['ESTUDIANTES', (string) $total],
        ];

        $row = 2;
        foreach ($infoRows as [$label, $val]) {
            if ($val === '' || $val === null) continue;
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

        // ── Barra de rango (mismo estilo que en el PDF) ───────────────────────
        if (!empty($rangeLabel)) {
            $sheet->setCellValue("A{$row}", mb_strtoupper($rangeLabel, 'UTF-8'));
            $sheet->mergeCells("A{$row}:{$lastLtr}{$row}");
            $sheet->getStyle("A{$row}:{$lastLtr}{$row}")->applyFromArray([
                'font'      => ['bold' => true, 'size' => 9, 'name' => 'Arial', 'color' => ['argb' => self::WHITE]],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::CYAN]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(14);
            $row++;
        }

        // ── Cabecera meses (merged por mes, fondo CYAN) ───────────────────────
        $monthRow = $row;
        $col      = $numFixed + 1;
        foreach ($byMonth as $monthKey => $monthSessions) {
            $parts    = explode('-', $monthKey);
            $label    = ($monthsEs[$parts[1]] ?? 'MES') . ' ' . $parts[0];
            $span     = $monthSessions->count();
            $startLtr = Coordinate::stringFromColumnIndex($col);
            $endLtr   = Coordinate::stringFromColumnIndex($col + $span - 1);

            $sheet->setCellValue([$col, $monthRow], $label);
            if ($span > 1) {
                $sheet->mergeCells("{$startLtr}{$monthRow}:{$endLtr}{$monthRow}");
            }
            $sheet->getStyle("{$startLtr}{$monthRow}:{$endLtr}{$monthRow}")->applyFromArray([
                'font'      => ['bold' => true, 'size' => 8.5, 'name' => 'Arial', 'color' => ['argb' => self::WHITE]],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::CYAN]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::CYAN_DARK]]],
            ]);
            $col += $span;
        }

        // Columnas fijas de la fila de meses: N°, DNI, Nombre
        $sheet->setCellValue("A{$monthRow}", 'N°');
        $sheet->setCellValue("B{$monthRow}", 'DNI');
        $sheet->setCellValue("C{$monthRow}", 'APELLIDOS Y NOMBRES');
        $sheet->getStyle("A{$monthRow}:C{$monthRow}")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9, 'name' => 'Arial', 'color' => ['argb' => self::WHITE]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::DARK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("C{$monthRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getRowDimension($monthRow)->setRowHeight(18);
        $row++;

        // ── Cabecera días ─────────────────────────────────────────────────────
        $dayRow = $row;
        $sheet->setCellValue("A{$dayRow}", '');
        $sheet->setCellValue("B{$dayRow}", '');
        $sheet->setCellValue("C{$dayRow}", 'APELLIDOS Y NOMBRES');

        $col = $numFixed + 1;
        foreach ($sessions as $session) {
            $sheet->setCellValue([$col, $dayRow], Carbon::parse($session->date)->day);
            $col++;
        }

        $sheet->getStyle("A{$dayRow}:{$lastLtr}{$dayRow}")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 8.5, 'name' => 'Arial', 'color' => ['argb' => self::DARK]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::GRAY_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => [
                'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => self::CYAN]],
                'top'    => ['borderStyle' => Border::BORDER_THIN,   'color' => ['argb' => self::CYAN]],
            ],
        ]);
        $sheet->getStyle("C{$dayRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getRowDimension($dayRow)->setRowHeight(15);
        $row++;

        // ── Filas de datos ────────────────────────────────────────────────────
        $startRow     = $row;
        $statusColors = [
            'P' => ['bg' => self::COLOR_P, 'fg' => self::TEXT_P],
            'A' => ['bg' => self::COLOR_A, 'fg' => self::TEXT_A],
            'T' => ['bg' => self::COLOR_T, 'fg' => self::TEXT_T],
            'J' => ['bg' => self::COLOR_J, 'fg' => self::TEXT_J],
        ];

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
            foreach ($sessions as $session) {
                $value   = $rowData['data'][$session->codassistance_session] ?? '—';
                $dispVal = ($value === '—') ? '' : $value;
                $sheet->setCellValue([$col, $r], $dispVal);

                $colLtr = Coordinate::stringFromColumnIndex($col);
                $style  = [
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    'font'      => ['bold' => true, 'size' => 8.5, 'name' => 'Arial'],
                ];
                if (isset($statusColors[$value])) {
                    $style['fill'] = ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $statusColors[$value]['bg']]];
                    $style['font']['color'] = ['argb' => $statusColors[$value]['fg']];
                }
                $sheet->getStyle("{$colLtr}{$r}")->applyFromArray($style);
                $col++;
            }

            $sheet->getRowDimension($r)->setRowHeight(14);
        }

        // ── Borde externo de la tabla ─────────────────────────────────────────
        $lastDataRow = $startRow + count($rows) - 1;
        if ($lastDataRow >= $startRow) {
            $sheet->getStyle("A{$monthRow}:{$lastLtr}{$lastDataRow}")->applyFromArray([
                'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => self::CYAN]]],
            ]);
        }

        // ── Leyenda: tabla de 2 columnas (símbolo | descripción) ─────────────
        $legendRow   = $lastDataRow + 2;
        $legendItems = [
            ['P', 'Presente',    self::COLOR_P, self::TEXT_P],
            ['A', 'Ausente',     self::COLOR_A, self::TEXT_A],
            ['T', 'Tardanza',    self::COLOR_T, self::TEXT_T],
            ['J', 'Justificado', self::COLOR_J, self::TEXT_J],
        ];

        foreach ($legendItems as $idx => [$sym, $label, $bgColor, $textColor]) {
            $r = $legendRow + $idx;
            $sheet->setCellValue("A{$r}", $sym);
            $sheet->setCellValue("B{$r}", $label);
            $sheet->mergeCells("B{$r}:C{$r}");

            $sheet->getStyle("A{$r}")->applyFromArray([
                'font'      => ['bold' => true, 'size' => 9, 'name' => 'Arial', 'color' => ['argb' => $textColor]],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bgColor]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::GRAY_LINE]]],
            ]);
            $sheet->getStyle("B{$r}:C{$r}")->applyFromArray([
                'font'      => ['size' => 8.5, 'name' => 'Arial', 'color' => ['argb' => 'FF475569']],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::WHITE]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::GRAY_LINE]]],
            ]);
            $sheet->getRowDimension($r)->setRowHeight(13);
        }

        // ── Congelar encabezado y columnas fijas ──────────────────────────────
        $sheet->freezePane(Coordinate::stringFromColumnIndex($numFixed + 1) . $startRow);
    }
}
