<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class UniversityResultExport implements FromCollection, WithHeadings, WithMapping, WithTitle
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
            'Posición',
            'DNI',
            'Nombres',
            'Apellidos',
            'Carrera',
            'Ciclo',
            'Olimpiada',
            'Puntaje',
            'Beca',
        ];
    }

    public function map($result): array
    {
        $person = $result->person;

        return [
            $result->position ?? '-',
            $person?->identify_number ?? '-',
            $person?->firstname ?? '-',
            trim(($person?->lastname_father ?? '') . ' ' . ($person?->lastname_mom ?? '')),
            $result->career?->name_large ?? '-',
            $result->cycle?->name_large ?? '-',
            $result->olympic?->name ?? '-',
            $result->score,
            $result->type_scholarship,
        ];
    }

    public function title(): string
    {
        return 'Resultados Universitarios';
    }
}
