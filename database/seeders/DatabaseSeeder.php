<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * php artisan migrate:fresh --seed
 *
 *  1. CatalogSeeder   → tipos de documento, géneros, niveles, grados, secciones, carreras, ciclos
 *  2. SecuritySeeder  → perfiles, módulos del menú y permisos
 *  3. AdminUserSeeder → usuario administrador inicial (SEED_ADMIN_USER / SEED_ADMIN_PASSWORD)
 *  4. DemoSeeder      → datos de ejemplo (solo si SEED_DEMO_DATA=true, por defecto en local)
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CatalogSeeder::class,
            SecuritySeeder::class,
            AdminUserSeeder::class,
        ]);

        if (filter_var(env('SEED_DEMO_DATA', app()->environment('local')), FILTER_VALIDATE_BOOLEAN)) {
            $this->call(DemoSeeder::class);
        }
    }
}
