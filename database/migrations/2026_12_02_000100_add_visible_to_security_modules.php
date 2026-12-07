<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * visible = false: el módulo existe para los permisos pero no se muestra en el menú
 * (ej. Registro de notas y Generar informe, que se abren desde Asistencias).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('security.modules', function (Blueprint $table) {
            $table->boolean('visible')->default(true)->after('icon');
        });
    }

    public function down(): void
    {
        Schema::table('security.modules', function (Blueprint $table) {
            $table->dropColumn('visible');
        });
    }
};
