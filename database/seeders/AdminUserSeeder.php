<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Usuario administrador inicial.
 *
 * Credenciales configurables en .env:
 *   SEED_ADMIN_USER=admin
 *   SEED_ADMIN_PASSWORD=Admin2026*
 *
 * Se crea con must_change_password = true: en el primer ingreso el sistema
 * obliga a cambiar la contraseña.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $username = strtolower(env('SEED_ADMIN_USER', 'admin'));
        $password = env('SEED_ADMIN_PASSWORD', 'Admin2026*');

        if (DB::table('security.user')->where('username', $username)->exists()) {
            $this->command?->info("El usuario '{$username}' ya existe: no se modifica.");
            return;
        }

        $now = now();

        $codperson = DB::table('main.person')->insertGetId([
            'codtd_identify'  => 1,
            'codgender'       => 3,
            'identify_number' => '00000000',
            'firstname'       => 'Administrador',
            'lastname_father' => 'del',
            'lastname_mom'    => 'Sistema',
            'email'           => null,
            'nationality'     => 'PERUANA',
            'created_at'      => $now,
            'updated_at'      => $now,
        ], 'codperson');

        DB::table('security.user')->insert([
            'codprofile'           => SecuritySeeder::PROFILE_SUPERADMIN,
            'codperson'            => $codperson,
            'username'             => $username,
            'password'             => Hash::make($password),
            'is_active'            => 'Y',
            'is_super'             => 'Y',
            'must_change_password' => true,
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);

        $this->command?->info("Usuario administrador creado: {$username}");
    }
}
