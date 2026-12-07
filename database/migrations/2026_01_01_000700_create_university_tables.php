<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Olimpiadas universitarias: universidades y resultados por persona.
 * (Carreras y ciclos están en main.career / main.cycle.)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system.universities', function (Blueprint $table) {
            $table->bigIncrements('coduniversity');
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->string('logo')->nullable();
            $table->string('logo_server', 20)->nullable()->default('primary');
            $table->string('director')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('system.university_results', function (Blueprint $table) {
            $table->bigIncrements('coduniversity_result');
            $table->unsignedBigInteger('codolympic')->nullable();
            $table->unsignedBigInteger('codperson')->nullable();
            $table->unsignedBigInteger('codcareer')->nullable();
            $table->unsignedBigInteger('codcycle')->nullable();
            $table->decimal('score', 8, 2);
            $table->integer('position')->nullable();
            $table->char('type_scholarship', 2)->default('SB'); // SB | BC | BM
            $table->boolean('participated_school_olympic')->nullable()->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('codolympic')
                ->references('codolympic')->on('system.olympics')
                ->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('codperson')
                ->references('codperson')->on('main.person')
                ->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('codcareer')
                ->references('codcareer')->on('main.career')
                ->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('codcycle')
                ->references('codcycle')->on('main.cycle')
                ->nullOnDelete()->cascadeOnUpdate();

            // El controlador restaura eliminados (withTrashed): unicidad total.
            $table->unique(['codolympic', 'codperson']);
            $table->index('codperson');
            $table->index('codcareer');
            $table->index('codcycle');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system.university_results');
        Schema::dropIfExists('system.universities');
    }
};
