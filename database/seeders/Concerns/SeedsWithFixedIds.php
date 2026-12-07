<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Facades\DB;

trait SeedsWithFixedIds
{
    /**
     * Inserta/actualiza filas con id fijo y luego ajusta la secuencia
     * de PostgreSQL para que los próximos INSERT no choquen.
     */
    protected function upsertWithIds(string $table, string $key, array $rows): void
    {
        $now = now();

        foreach ($rows as $row) {
            DB::table($table)->updateOrInsert(
                [$key => $row[$key]],
                array_merge($row, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        $this->syncSequence($table, $key);
    }

    protected function syncSequence(string $table, string $key): void
    {
        DB::statement(
            "SELECT setval(pg_get_serial_sequence(?, ?), GREATEST((SELECT COALESCE(MAX({$key}), 0) FROM {$table}), 1))",
            [$table, $key]
        );
    }
}
