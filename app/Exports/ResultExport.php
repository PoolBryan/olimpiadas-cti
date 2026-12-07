<?php

namespace App\Exports;

use App\Models\System\Result;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use Carbon\Carbon;

class ResultExport implements WithMultipleSheets
{
    protected $olympicId;
    protected $schoolId;
    protected $gradeId;
    protected $sectionId;
    protected $keyword;

    public function __construct(
        $olympicId  = null,
        $schoolId   = null,
        $gradeId    = null,
        $sectionId  = null,
        $keyword    = null
    ) {
        $this->olympicId  = $olympicId;
        $this->schoolId   = $schoolId;
        $this->gradeId    = $gradeId;
        $this->sectionId  = $sectionId;
        $this->keyword    = $keyword;
    }

    public function sheets(): array
    {
        return [
            new ResultRankingSheet(
                $this->olympicId,
                $this->schoolId,
                $this->gradeId,
                $this->sectionId,
                $this->keyword
            ),
        ];
    }
}


/* =============================================
   TRAIT: Header institucional reutilizable
============================================= */
trait InstitutionHeaderResult
{
    protected function insertHeader(
        Worksheet $sheet,
        string $lastCol,
        string $reportTitle,
        string $accentArgb
    ): void {
        $sheet->insertNewRowBefore(1, 7);

        $sheet->getRowDimension(1)->setRowHeight(6);
        $sheet->getRowDimension(2)->setRowHeight(32);
        $sheet->getRowDimension(3)->setRowHeight(20);
        $sheet->getRowDimension(4)->setRowHeight(6);
        $sheet->getRowDimension(5)->setRowHeight(26);
        $sheet->getRowDimension(6)->setRowHeight(15);
        $sheet->getRowDimension(7)->setRowHeight(8);

        $allCols   = $this->colRange('A', $lastCol);
        $totalCols = count($allCols);
        $midStart  = 'C';
        $midEnd    = $totalCols >= 4 ? $allCols[$totalCols - 2] : $allCols[$totalCols - 1];

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:B3");
        $sheet->mergeCells("{$midStart}2:{$midEnd}2");
        $sheet->mergeCells("{$midStart}3:{$midEnd}3");
        $sheet->mergeCells("{$lastCol}2:{$lastCol}3");
        $sheet->mergeCells("A4:{$lastCol}4");
        $sheet->mergeCells("A5:{$lastCol}5");
        $sheet->mergeCells("A6:{$lastCol}6");
        $sheet->mergeCells("A7:{$lastCol}7");

        $sheet->getStyle("A1:{$lastCol}4")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFFFFFF']],
        ]);

        foreach ([1, 4] as $r) {
            $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $accentArgb]],
            ]);
        }

        $sheet->getStyle("A1:{$lastCol}4")->applyFromArray([
            'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE2E8F0']]],
        ]);

        $sheet->setCellValue("{$midStart}2", 'INSTITUCIÓN EDUCATIVA SANTA ROSA');
        $sheet->getStyle("{$midStart}2")->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'name' => 'Arial', 'color' => ['argb' => 'FF1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->setCellValue("{$midStart}3", 'Assistance Control System  ·  Olimpiadas Escolares');
        $sheet->getStyle("{$midStart}3")->applyFromArray([
            'font' => ['size' => 12, 'name' => 'Arial', 'color' => ['argb' => 'FF64748B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->mergeCells("A5:{$lastCol}5");
        $sheet->setCellValue('A5', mb_strtoupper($reportTitle) . '     |     Generado el ' . Carbon::now()->format('d/m/Y') . ' a las ' . Carbon::now()->format('H:i') . ' hrs.');
        $sheet->getStyle('A5')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'name' => 'Arial', 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $accentArgb]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(5)->setRowHeight(24);

        // Logo colegio
        $logoSchool = public_path('img/logo_school.png');
        if (file_exists($logoSchool)) {
            $d1 = new Drawing();
            $d1->setName('Logo Colegio')->setDescription('I.E. Santa Rosa')
               ->setPath($logoSchool)->setHeight(60)->setCoordinates('A2')
               ->setOffsetX(10)->setOffsetY(6)->setWorksheet($sheet);
        }

        // Logo sistema
        $logoSys = public_path('img/logo.png');
        if (file_exists($logoSys)) {
            $d2 = new Drawing();
            $d2->setName('Olimpiadas Escolares')->setDescription('Olimpiadas Escolares')
               ->setPath($logoSys)->setHeight(44)->setCoordinates("{$lastCol}2")
               ->setOffsetX(4)->setOffsetY(10)->setWorksheet($sheet);
        }
    }

    private function colRange(string $from, string $to): array
    {
        $cols = [];
        $current = strtoupper($from);
        $end     = strtoupper($to);
        while (true) {
            $cols[] = $current;
            if ($current === $end) break;
            $current = $this->nextCol($current);
            if (strlen($current) > strlen($end) + 1) break;
        }
        return $cols;
    }

    private function nextCol(string $col): string
    {
        $col = strtoupper($col);
        $len = strlen($col);
        for ($i = $len - 1; $i >= 0; $i--) {
            if ($col[$i] !== 'Z') {
                return substr($col, 0, $i) . chr(ord($col[$i]) + 1) . str_repeat('A', $len - $i - 1);
            }
        }
        return str_repeat('A', $len + 1);
    }
}


/* =============================================
   HOJA: RANKING DE RESULTADOS
============================================= */
class ResultRankingSheet implements FromQuery, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithTitle, WithEvents
{
    use InstitutionHeaderResult;

    protected $olympicId;
    protected $schoolId;
    protected $gradeId;
    protected $sectionId;
    protected $keyword;

    const GOLD       = 'FFB8860B';   // acento dorado
    const CYAN       = 'FF00B0CA';
    const WHITE      = 'FFFFFFFF';
    const DARK       = 'FF1E293B';
    const ROW_ALT    = 'FFFFF8E1';
    const ROW_BORDER = 'FFFFE0B2';

    public function __construct($olympicId, $schoolId, $gradeId, $sectionId, $keyword)
    {
        $this->olympicId  = $olympicId;
        $this->schoolId   = $schoolId;
        $this->gradeId    = $gradeId;
        $this->sectionId  = $sectionId;
        $this->keyword    = $keyword;
    }

    public function title(): string { return 'Ranking'; }

    public function query()
    {
        $query = Result::with(
            'olympic_school.olympic',
            'olympic_school.school',
            'student.person',
            'grade',
            'section'
        )->orderBy('position')->orderBy('score', 'DESC');

        if (!empty($this->olympicId)) {
            $query->whereHas('olympic_school', fn($q) => $q->where('codolympic', $this->olympicId));
        }
        if (!empty($this->schoolId)) {
            $query->whereHas('olympic_school', fn($q) => $q->where('codschool', $this->schoolId));
        }
        if (!empty($this->gradeId))   $query->where('codgrade',   $this->gradeId);
        if (!empty($this->sectionId)) $query->where('codsection', $this->sectionId);
        if (!empty($this->keyword)) {
            $query->whereHas('student.person', fn($p) =>
                $p->where('firstname',       'ILIKE', "%{$this->keyword}%")
                  ->orWhere('lastname_father','ILIKE', "%{$this->keyword}%")
                  ->orWhere('identify_number','ILIKE', "%{$this->keyword}%")
            );
        }

        return $query;
    }

    public function headings(): array
    {
        return ['Pos.', 'DNI', 'Nombre completo', 'Olimpiada', 'Colegio', 'Grado', 'Sección', 'Puntaje'];
    }

    public function map($row): array
    {
        $person = $row->student?->person;
        return [
            $row->position ?? '-',
            $person?->identify_number ?? '-',
            trim(
                ($person?->firstname       ?? '') . ' ' .
                ($person?->lastname_father ?? '') . ' ' .
                ($person?->lastname_mom    ?? '')
            ),
            $row->olympic_school?->olympic?->name ?? '-',
            $row->olympic_school?->school?->name  ?? '-',
            $row->grade?->name_large   ?? '-',
            $row->section?->name_large ?? '-',
            $row->score ?? '-',
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 7,
            'B' => 14,
            'C' => 34,
            'D' => 24,
            'E' => 28,
            'F' => 20,
            'G' => 12,
            'H' => 10,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet   = $event->sheet->getDelegate();
                $lastCol = 'H';

                $this->insertHeader($sheet, $lastCol, 'Ranking de Resultados', self::GOLD);

                $headerRow = 8;
                $lastRow   = $sheet->getHighestRow();

                // Cabecera de tabla
                $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
                    'font'      => ['bold' => true, 'size' => 9, 'color' => ['argb' => self::WHITE], 'name' => 'Arial'],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::GOLD]],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders'   => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => 'FF8B6914']]],
                ]);
                $sheet->getRowDimension($headerRow)->setRowHeight(22);

                // Filas de datos
                for ($i = $headerRow + 1; $i <= $lastRow; $i++) {
                    $isEven = ($i % 2 === 0);
                    $sheet->getStyle("A{$i}:{$lastCol}{$i}")->applyFromArray([
                        'font'      => ['size' => 9, 'name' => 'Arial', 'color' => ['argb' => self::DARK]],
                        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $isEven ? self::ROW_ALT : self::WHITE]],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                        'borders'   => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::ROW_BORDER]]],
                    ]);
                    // Centrar columnas: Pos, DNI, Grado, Sección, Puntaje
                    foreach (['A', 'B', 'F', 'G', 'H'] as $col) {
                        $sheet->getStyle("{$col}{$i}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }
                    $sheet->getRowDimension($i)->setRowHeight(18);

                    // Medallar posiciones top 3
                    $pos = $sheet->getCell("A{$i}")->getValue();
                    [$fg, $bg] = match ((int)$pos) {
                        1 => ['FF7B5200', 'FFFFF3CD'],  // oro
                        2 => ['FF5A6370', 'FFF1F5F9'],  // plata
                        3 => ['FF7B3F00', 'FFFFF0E8'],  // bronce
                        default => [self::DARK, $isEven ? self::ROW_ALT : self::WHITE],
                    };
                    $sheet->getStyle("A{$i}")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 9, 'color' => ['argb' => $fg]],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bg]],
                    ]);

                    // Color puntaje
                    $score = (float)$sheet->getCell("H{$i}")->getValue();
                    [$sfg, $sbg] = match(true) {
                        $score >= 18 => ['FF166534', 'FFD1FAE5'],
                        $score >= 14 => ['FF5A6C00', 'FFEEF9C4'],
                        $score >= 11 => ['FF92400E', 'FFFEF3C7'],
                        default      => ['FF9B1C1C', 'FFFEE2E2'],
                    };
                    $sheet->getStyle("H{$i}")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 9, 'color' => ['argb' => $sfg]],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $sbg]],
                    ]);
                }

                // Borde exterior tabla
                $sheet->getStyle("A{$headerRow}:{$lastCol}{$lastRow}")->applyFromArray([
                    'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => self::GOLD]]],
                ]);

                $sheet->freezePane('A' . ($headerRow + 1));
                $sheet->setAutoFilter("A{$headerRow}:{$lastCol}{$headerRow}");
            },
        ];
    }

    public function styles(Worksheet $sheet): array { return []; }
}