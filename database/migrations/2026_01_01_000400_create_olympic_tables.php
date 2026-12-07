<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Olimpiadas escolares: periodos, olimpiadas, colegios, estudiantes y resultados.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system.period', function (Blueprint $table) {
            $table->bigIncrements('codperiod');
            $table->string('name');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('system.olympics', function (Blueprint $table) {
            $table->bigIncrements('codolympic');
            $table->unsignedBigInteger('codperiod')->nullable();
            $table->string('name');
            $table->string('type', 20)->default('escolar'); // escolar | universitaria
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('codperiod')
                ->references('codperiod')->on('system.period')
                ->nullOnDelete()->cascadeOnUpdate();
            $table->index('codperiod');
        });

        Schema::create('system.schools', function (Blueprint $table) {
            $table->bigIncrements('codschool');
            $table->string('name')->nullable();
            $table->string('slug')->nullable();
            $table->string('web_api')->nullable();
            $table->text('description')->nullable();
            $table->string('logo')->nullable();
            $table->string('logo_server', 20)->nullable()->default('primary');
            $table->string('director')->nullable();
            $table->string('sudirector')->nullable();
            $table->boolean('show_result')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('slug');
        });

        Schema::create('system.olympic_school', function (Blueprint $table) {
            $table->bigIncrements('codolympic_school');
            $table->unsignedBigInteger('codolympic')->nullable();
            $table->unsignedBigInteger('codschool')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('codolympic')
                ->references('codolympic')->on('system.olympics')
                ->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('codschool')
                ->references('codschool')->on('system.schools')
                ->nullOnDelete()->cascadeOnUpdate();
            $table->index('codolympic');
            $table->index('codschool');
        });

        Schema::create('system.student', function (Blueprint $table) {
            $table->bigIncrements('codstudent');
            $table->unsignedBigInteger('codperson')->nullable();
            $table->unsignedBigInteger('codschool')->nullable();
            $table->string('carnet')->nullable();
            $table->string('carnet_server', 20)->nullable()->default('primary');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('codperson')
                ->references('codperson')->on('main.person')
                ->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('codschool')
                ->references('codschool')->on('system.schools')
                ->nullOnDelete()->cascadeOnUpdate();
            $table->index('codperson');
            $table->index('codschool');
        });

        Schema::create('system.results', function (Blueprint $table) {
            $table->bigIncrements('codresult');
            $table->unsignedBigInteger('codolympic_school')->nullable();
            $table->unsignedBigInteger('codstudent')->nullable();
            $table->unsignedBigInteger('codgrade')->nullable();
            $table->unsignedBigInteger('codsection')->nullable();
            $table->decimal('score', 8, 2);
            $table->integer('position')->nullable();
            // SB = sin beca, BC = beca completa, BM = media beca
            $table->char('type_scholarship', 2)->default('SB');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('codolympic_school')
                ->references('codolympic_school')->on('system.olympic_school')
                ->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('codstudent')
                ->references('codstudent')->on('system.student')
                ->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('codgrade')
                ->references('codgrade')->on('main.grade')
                ->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('codsection')
                ->references('codsection')->on('main.section')
                ->nullOnDelete()->cascadeOnUpdate();

            // El controlador restaura resultados eliminados (withTrashed), por eso
            // la unicidad incluye también los registros con soft delete.
            $table->unique(['codolympic_school', 'codstudent']);
            $table->index('codstudent');
            $table->index('codgrade');
            $table->index('codsection');
        });

        DB::statement("ALTER TABLE system.results ADD CONSTRAINT results_type_scholarship_check CHECK (type_scholarship IN ('SB','BC','BM'))");
        DB::statement('CREATE UNIQUE INDEX schools_name_unique ON system.schools (name) WHERE deleted_at IS NULL');
        DB::statement('CREATE UNIQUE INDEX olympic_school_unique ON system.olympic_school (codolympic, codschool) WHERE deleted_at IS NULL');
        DB::statement('CREATE UNIQUE INDEX student_person_school_unique ON system.student (codperson, codschool) WHERE deleted_at IS NULL');
        // Solo un periodo activo a la vez
        DB::statement('CREATE UNIQUE INDEX period_single_active ON system.period (is_active) WHERE is_active AND deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('system.results');
        Schema::dropIfExists('system.student');
        Schema::dropIfExists('system.olympic_school');
        Schema::dropIfExists('system.schools');
        Schema::dropIfExists('system.olympics');
        Schema::dropIfExists('system.period');
    }
};
