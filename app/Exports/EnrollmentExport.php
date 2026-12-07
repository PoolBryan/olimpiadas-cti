<?php

namespace App\Exports;

use App\Models\System\Enrollment;
use App\Models\System\Course;
use App\Models\System\Period;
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

class EnrollmentExport implements FromQuery, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithTitle, WithEvents
{
    // ── Paleta de colores ─────────────────────────────────────────────────
    const BLUE      = 'FF1450C8';   // Azul institucional
    const YELLOW      = 'f4d10c';   // Amarillo
    const BLUE_MID  = 'FF2563D4';
    const WHITE     = 'FFFFFFFF';
    const DARK      = 'FF0F172A';
    const ROW_ALT   = 'FFF0F5FF';
    const ROW_BORDER = 'FFD4DFF8';
    const GRAY_SOFT = 'FF94A3B8';

    protected $codperiod;
    protected $codcourse;
    protected $keyword;
    protected $courseInfo;
    protected $periodInfo;

    public function __construct(
        $codperiod  = null,
        $codcourse  = null,
        $keyword    = null
    ) {
        $this->codperiod  = $codperiod;
        $this->codcourse  = $codcourse;
        $this->keyword    = $keyword;
        $this->courseInfo = $codcourse ? Course::find($codcourse) : null;
        $this->periodInfo = $codperiod ? Period::find($codperiod) : null;
    }

    public function title(): string
    {
        return 'Matriculados';
    }

    // ── Query sobre Enrollment para filtrar con precisión ────────────────
    // Se itera sobre matrículas (no sobre estudiantes) para que los filtros
    // de curso y periodo sean exactos: cada fila = una matrícula específica.
    public function query()
    {
        $query = Enrollment::with([
            'student.person',
            'course',
            'period',
        ]);

        if ($this->codperiod) {
            $query->where('codperiod', $this->codperiod);
        }

        if ($this->codcourse) {
            $query->where('codcourse', $this->codcourse);
        }

        if ($this->keyword) {
            $kw = $this->keyword;
            $query->whereHas(
                'student.person',
                fn($p) => $p->where('firstname',      'ILIKE', "%{$kw}%")
                    ->orWhere('lastname_father', 'ILIKE', "%{$kw}%")
                    ->orWhere('lastname_mom',    'ILIKE', "%{$kw}%")
                    ->orWhere('identify_number', 'ILIKE', "%{$kw}%")
            );
        }

        return $query->orderBy('codenrollment');
    }

    // ── Encabezados de columna ────────────────────────────────────────────
    public function headings(): array
    {
        return [
            '#',
            'DNI',
            'Apellidos y Nombres',
            'Celular',
            'Curso',
            'Periodo',
        ];
    }

    // ── Mapeo de filas ────────────────────────────────────────────────────
    public function map($enrollment): array
    {
        static $i = 0;
        $i++;

        $person = $enrollment->student?->person;

        return [
            $i,
            $person?->identify_number ?? '—',
            trim(
                ($person?->lastname_father ?? '') . ' ' .
                    ($person?->lastname_mom    ?? '') . ', ' .
                    ($person?->firstname       ?? '')
            ),
            $person?->phone ?? '—',
            $enrollment->course?->name ?? '—',
            $enrollment->period?->name ?? '—',
        ];
    }

    // ── Anchos de columna ─────────────────────────────────────────────────
    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 14,
            'C' => 38,
            'D' => 16,
            'E' => 30,
            'F' => 20,
        ];
    }

    // ── Eventos (header institucional + estilos) ──────────────────────────
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet   = $event->sheet->getDelegate();
                $lastCol = 'F';

                $this->insertHeader($sheet, $lastCol);

                $headerRow = 6;
                $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
                    'font' => [
                        'bold'  => true,
                        'size'  => 10,
                        'color' => ['argb' => self::WHITE],
                        'name'  => 'Arial',
                    ],
                    'fill' => [
                        'fillType'   => Fill::FILL_SOLID,
                        'startColor' => ['argb' => self::BLUE],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'bottom' => [
                            'borderStyle' => Border::BORDER_MEDIUM,
                            'color'       => ['argb' => 'FF0A3A9A'],
                        ],
                    ],
                ]);

                $sheet->getRowDimension($headerRow)->setRowHeight(24);

                $lastRow = $sheet->getHighestRow();

                // ── Filas de datos ───────────────────────────────────────
                for ($i = $headerRow + 1; $i <= $lastRow; $i++) {
                    $isEven = ($i % 2 === 0);
                    $sheet->getStyle("A{$i}:{$lastCol}{$i}")->applyFromArray([
                        'font'      => ['size' => 9, 'name' => 'Arial', 'color' => ['argb' => self::DARK]],
                        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $isEven ? self::ROW_ALT : self::WHITE]],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                        'borders'   => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::ROW_BORDER]]],
                    ]);
                    // Columnas centradas: #, DNI, Celular, Periodo
                    foreach (['A', 'B', 'D', 'F'] as $col) {
                        $sheet->getStyle("{$col}{$i}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }
                    $sheet->getRowDimension($i)->setRowHeight(18);
                }

                // ── Borde externo de la tabla ────────────────────────────
                $sheet->getStyle("A{$headerRow}:{$lastCol}{$lastRow}")->applyFromArray([
                    'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => self::BLUE]]],
                ]);

                // ── Fila de totales ──────────────────────────────────────
                // $totalRow = $lastRow + 1;
                // $sheet->setCellValue("A{$totalRow}", 'TOTAL');
                // $sheet->setCellValue("B{$totalRow}", "={$lastRow}-{$headerRow}");
                // $sheet->mergeCells("A{$totalRow}:A{$totalRow}");
                // $sheet->getStyle("A{$totalRow}:{$lastCol}{$totalRow}")->applyFromArray([
                //     'font'      => ['bold' => true, 'size' => 9, 'name' => 'Arial', 'color' => ['argb' => self::WHITE]],
                //     'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::BLUE_MID]],
                //     'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                //     'borders'   => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => self::BLUE]]],
                // ]);
                // $sheet->getStyle("C{$totalRow}:{$lastCol}{$totalRow}")->applyFromArray([
                //     'font' => ['bold' => false, 'italic' => true, 'color' => ['argb' => 'FFD0DCFF']],
                // ]);
                // $sheet->setCellValue("C{$totalRow}", 'estudiantes matriculados');
                // $sheet->getRowDimension($totalRow)->setRowHeight(20);

                // $sheet->freezePane('A' . ($headerRow + 1));
                // $sheet->setAutoFilter("A{$headerRow}:{$lastCol}{$headerRow}");
            },
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [];
    }

    // ── Header institucional ──────────────────────────────────────────────
    // ── Header institucional ──────────────────────────────────────────────
    protected function insertHeader(Worksheet $sheet, string $lastCol): void
    {
        // Insertar filas
        $sheet->insertNewRowBefore(1, 5);

        /*
    |--------------------------------------------------------------------------
    | ALTURAS
    |--------------------------------------------------------------------------
    */
        $sheet->getRowDimension(1)->setRowHeight(6);
        $sheet->getRowDimension(2)->setRowHeight(42);
        $sheet->getRowDimension(3)->setRowHeight(24);
        $sheet->getRowDimension(4)->setRowHeight(26);
        $sheet->getRowDimension(5)->setRowHeight(8);

        /*
    |--------------------------------------------------------------------------
    | MERGE CELLS
    |--------------------------------------------------------------------------
    */
        $sheet->mergeCells("A1:{$lastCol}1");

        // Logos
        $sheet->mergeCells("A2:B4");

        // Contenido central
        $sheet->mergeCells("C2:E2");
        $sheet->mergeCells("C3:E3");
        $sheet->mergeCells("C4:E4");
        // Barra inferior
        $sheet->mergeCells("A5:{$lastCol}5");

        /*
    |--------------------------------------------------------------------------
    | FONDO GENERAL
    |--------------------------------------------------------------------------
    */
        $sheet->getStyle("A1:{$lastCol}5")->applyFromArray([
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['argb' => self::WHITE],
            ],
        ]);

        // Barra superior
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['argb' => self::YELLOW],
            ],
        ]);

        // Barra inferior
        $sheet->getStyle("A5:{$lastCol}5")->applyFromArray([
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['argb' => self::YELLOW],
            ],
        ]);

        /*
    |--------------------------------------------------------------------------
    | BORDE EXTERNO
    |--------------------------------------------------------------------------
    */
        $sheet->getStyle("A1:{$lastCol}5")->applyFromArray([
            'borders' => [
                'outline' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['argb' => 'FFDCE3F0'],
                ],
            ],
        ]);

        /*
    |--------------------------------------------------------------------------
    | NOMBRE INSTITUCIÓN
    |--------------------------------------------------------------------------
    */
        $sheet->setCellValue(
            'C2',
            'CENTRO DE TECNOLOGÍAS DE INFORMACIÓN'
        );

        $sheet->getStyle('C2')->applyFromArray([
            'font' => [
                'bold'  => true,
                'size'  => 16,
                'name'  => 'Arial',
                'color' => ['argb' => self::BLUE],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);

        /*
    |--------------------------------------------------------------------------
    | CURSO
    |--------------------------------------------------------------------------
    */
        $courseName = $this->courseInfo?->name ?? 'CURSO GENERAL';

        $sheet->setCellValue(
            'C3',
            mb_strtoupper($courseName)
        );

        $sheet->getStyle('C3')->applyFromArray([
            'font' => [
                'bold'  => true,
                'size'  => 11,
                'name'  => 'Arial',
                'color' => ['argb' => self::DARK],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);

        /*
    |--------------------------------------------------------------------------
    | TÍTULO REPORTE
    |--------------------------------------------------------------------------
    */
        $sheet->setCellValue(
            'C4',
            'LISTA DE ESTUDIANTES MATRICULADOS'
        );

        $sheet->getStyle('C4')->applyFromArray([
            'font' => [
                'bold'  => true,
                'size'  => 13,
                'name'  => 'Arial',
                'color' => ['argb' => 'FF111827'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);

        /*
    |--------------------------------------------------------------------------
    | LOGO IZQUIERDO
    |--------------------------------------------------------------------------
    */
        $logoUnsm = public_path('img/logo_unsm.png');

        if (file_exists($logoUnsm)) {

            $drawing = new Drawing();
            $drawing->setName('UNSM');
            $drawing->setDescription('Logo UNSM');
            $drawing->setPath($logoUnsm);

            // Tamaño más elegante
            $drawing->setHeight(58);

            // Posición
            $drawing->setCoordinates('A2');

            // Ajustes finos
            $drawing->setOffsetX(18);
            $drawing->setOffsetY(6);

            $drawing->setWorksheet($sheet);
        }

        /*
    |--------------------------------------------------------------------------
    | LOGO DERECHO
    |--------------------------------------------------------------------------
    */
        $logoCti = public_path('img/logo_cti.png');

        if (file_exists($logoCti)) {

            $drawing = new Drawing();
            $drawing->setName('CTI');
            $drawing->setDescription('Logo CTI');
            $drawing->setPath($logoCti);

            $drawing->setHeight(50);

            // Fijar en columna F para que no se desordene
            $drawing->setCoordinates('F2');
            $drawing->setOffsetX(10);
            $drawing->setOffsetY(10);

            $drawing->setWorksheet($sheet);
        }
    }
}
