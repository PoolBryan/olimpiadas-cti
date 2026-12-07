<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogos generales (esquema main).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Tipos de documento de identidad (DNI, CE, ...)
        Schema::create('main.td_identify', function (Blueprint $table) {
            $table->bigIncrements('codtd_identify');
            $table->char('codsunat', 2);
            $table->string('name_large');
            $table->string('name_short');
            $table->integer('length')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('main.gender', function (Blueprint $table) {
            $table->bigIncrements('codgender');
            $table->string('name_large');
            $table->string('name_short');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('main.civil_status', function (Blueprint $table) {
            $table->bigIncrements('codcivil_status');
            $table->string('name_large');
            $table->string('name_short')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Niveles educativos (PRIMARIA, SECUNDARIA)
        Schema::create('main.level', function (Blueprint $table) {
            $table->bigIncrements('codlevel');
            $table->string('name_large');
            $table->string('name_short')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Grados por nivel
        Schema::create('main.grade', function (Blueprint $table) {
            $table->bigIncrements('codgrade');
            $table->unsignedBigInteger('codlevel')->nullable();
            $table->string('name_large');
            $table->string('name_short')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('codlevel', 'fk_grade_level')
                ->references('codlevel')->on('main.level')
                ->restrictOnDelete();
            $table->index('codlevel');
        });

        // Secciones (A, B, C, ...)
        Schema::create('main.section', function (Blueprint $table) {
            $table->bigIncrements('codsection');
            $table->string('name_large')->nullable();
            $table->string('name_short')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Carreras universitarias
        Schema::create('main.career', function (Blueprint $table) {
            $table->bigIncrements('codcareer');
            $table->string('name_large');
            $table->string('name_short')->nullable();
            $table->char('status', 1)->default('A');
            $table->timestamps();
            $table->softDeletes();
        });

        // Ciclos universitarios
        Schema::create('main.cycle', function (Blueprint $table) {
            $table->bigIncrements('codcycle');
            $table->string('name_large');
            $table->string('name_short')->nullable();
            $table->integer('order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        // Únicos solo entre registros vigentes (permite recrear tras soft delete)
        DB::statement('CREATE UNIQUE INDEX grade_level_name_unique ON main.grade (codlevel, name_large) WHERE deleted_at IS NULL');
        DB::statement('CREATE UNIQUE INDEX section_name_unique ON main.section (name_large) WHERE deleted_at IS NULL');
        DB::statement('CREATE UNIQUE INDEX career_name_unique ON main.career (name_large) WHERE deleted_at IS NULL');
        DB::statement('CREATE UNIQUE INDEX cycle_name_unique ON main.cycle (name_large) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        foreach (['cycle', 'career', 'section', 'grade', 'level', 'civil_status', 'gender', 'td_identify'] as $table) {
            Schema::dropIfExists("main.{$table}");
        }
    }
};
