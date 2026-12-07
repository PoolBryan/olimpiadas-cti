<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Esquemas de PostgreSQL usados por el sistema.
 *
 *  - main     : catálogos y personas
 *  - security : usuarios, perfiles, módulos y permisos
 *  - system   : olimpiadas, colegios, cursos, asistencia, notas, resultados
 *  - audit    : bitácora de auditoría
 */
return new class extends Migration
{
    private array $schemas = ['main', 'security', 'system', 'audit'];

    public function up(): void
    {
        foreach ($this->schemas as $schema) {
            DB::statement("CREATE SCHEMA IF NOT EXISTS {$schema}");
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->schemas) as $schema) {
            DB::statement("DROP SCHEMA IF EXISTS {$schema} CASCADE");
        }
    }
};
