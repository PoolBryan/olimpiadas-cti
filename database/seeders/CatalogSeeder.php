<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsWithFixedIds;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Catálogos base. Algunos ids son fijos porque el código los usa:
 *  - codtd_identify = 1 → DNI (ResultController, UniversityResultController)
 *  - codgender 1/2      → Masculino/Femenino (foto por defecto en Person)
 */
class CatalogSeeder extends Seeder
{
    use SeedsWithFixedIds;

    public function run(): void
    {
        $this->upsertWithIds('main.td_identify', 'codtd_identify', [
            ['codtd_identify' => 1, 'codsunat' => '01', 'name_large' => 'Documento Nacional de Identidad', 'name_short' => 'DNI', 'length' => 8],
            ['codtd_identify' => 2, 'codsunat' => '04', 'name_large' => 'Carnet de Extranjería', 'name_short' => 'CE', 'length' => 12],
            ['codtd_identify' => 3, 'codsunat' => '07', 'name_large' => 'Pasaporte', 'name_short' => 'PAS', 'length' => 12],
        ]);

        $this->upsertWithIds('main.gender', 'codgender', [
            ['codgender' => 1, 'name_large' => 'Masculino', 'name_short' => 'M'],
            ['codgender' => 2, 'name_large' => 'Femenino', 'name_short' => 'F'],
            ['codgender' => 3, 'name_large' => 'No especificado', 'name_short' => 'N'],
        ]);

        $this->upsertWithIds('main.civil_status', 'codcivil_status', [
            ['codcivil_status' => 1, 'name_large' => 'Soltero/a', 'name_short' => 'S'],
            ['codcivil_status' => 2, 'name_large' => 'Casado/a', 'name_short' => 'C'],
            ['codcivil_status' => 3, 'name_large' => 'Divorciado/a', 'name_short' => 'D'],
            ['codcivil_status' => 4, 'name_large' => 'Viudo/a', 'name_short' => 'V'],
        ]);

        $this->upsertWithIds('main.level', 'codlevel', [
            ['codlevel' => 1, 'name_large' => 'PRIMARIA', 'name_short' => 'primary'],
            ['codlevel' => 2, 'name_large' => 'SECUNDARIA', 'name_short' => 'secondary'],
        ]);

        $grades = [
            1 => ['Primero', 'Segundo', 'Tercero', 'Cuarto', 'Quinto', 'Sexto'],
            2 => ['Primero', 'Segundo', 'Tercero', 'Cuarto', 'Quinto'],
        ];
        foreach ($grades as $codlevel => $names) {
            foreach ($names as $i => $name) {
                $this->upsertNatural('main.grade', ['codlevel' => $codlevel, 'name_large' => $name], ['name_short' => (string) ($i + 1)]);
            }
        }

        foreach (['A', 'B', 'C', 'D', 'E'] as $section) {
            $this->upsertNatural('main.section', ['name_large' => $section], ['name_short' => $section]);
        }

        $careers = [
            ['Ingeniería de Sistemas e Informática', 'IS'],
            ['Ingeniería Civil', 'IC'],
            ['Ingeniería Agroindustrial', 'IA'],
            ['Ingeniería Ambiental', 'IAM'],
            ['Administración', 'ADM'],
            ['Contabilidad', 'CONT'],
            ['Economía', 'ECO'],
            ['Medicina Humana', 'MH'],
            ['Obstetricia', 'OBS'],
            ['Enfermería', 'ENF'],
            ['Derecho y Ciencias Políticas', 'DER'],
            ['Educación', 'EDU'],
        ];
        foreach ($careers as [$name, $short]) {
            $this->upsertNatural('main.career', ['name_large' => $name], ['name_short' => $short, 'status' => 'A']);
        }

        $cycles = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'];
        foreach ($cycles as $i => $roman) {
            $this->upsertNatural('main.cycle', ['name_large' => "{$roman} Ciclo"], ['name_short' => $roman, 'order' => $i + 1]);
        }
    }

    private function upsertNatural(string $table, array $keys, array $values): void
    {
        $now = now();
        $exists = DB::table($table)->where($keys)->whereNull('deleted_at')->exists();

        if ($exists) {
            DB::table($table)->where($keys)->whereNull('deleted_at')->update($values + ['updated_at' => $now]);
        } else {
            DB::table($table)->insert($keys + $values + ['created_at' => $now, 'updated_at' => $now]);
        }
    }
}
