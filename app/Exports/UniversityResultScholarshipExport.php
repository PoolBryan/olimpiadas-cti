<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class UniversityResultScholarshipExport extends DefaultValueBinder implements FromCollection, WithHeadings, WithMapping, WithTitle, WithCustomValueBinder
{
    protected Collection $results;

    public function __construct(Collection $results)
    {
        $this->results = $results;
    }

    public function collection(): Collection
    {
        return $this->results;
    }

    public function headings(): array
    {
        return [
            'Celular',
            'Nombres y Apellidos',
            'Beneficio',
            'Fecha de registro',
        ];
    }

    public function map($result): array
    {
        $person = $result->person;

        $phone = preg_replace('/^(51|0051|\+51)/', '', trim($person?->phone ?? ''));

        $fullname = trim(($person?->firstname ?? '') . ' ' . ($person?->lastname_father ?? '') . ' ' . ($person?->lastname_mom ?? ''));

        $benefit = match ($result->type_scholarship) {
            'BC' => 'Beca completa',
            'BM' => 'Media beca',
            default => '-',
        };

        return [
            $phone !== '' ? '+51' . $phone : '-',
            $fullname !== '' ? $fullname : '-',
            $benefit,
            $result->created_at?->format('d/m/Y H:i') ?? '-',
        ];
    }

    public function title(): string
    {
        return 'Ganadores de Becas';
    }

    public function bindValue(Cell $cell, $value): bool
    {
        // El celular va con "+51" y no debe ser interpretado como número (perdería el "+").
        if ($cell->getColumn() === 'A') {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
