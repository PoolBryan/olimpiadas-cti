<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Asistencia: sesiones por curso, marcaciones (entrada/salida) y
 * justificaciones enviadas por los padres.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system.assistance_session', function (Blueprint $table) {
            $table->bigIncrements('codassistance_session');
            $table->unsignedBigInteger('codcourse');
            $table->date('date');
            $table->timestamp('time_opening');
            $table->timestamp('time_ending')->nullable();
            // entry = tomando ingresos, exit = tomando salidas, closed = finalizada
            $table->enum('mode', ['entry', 'exit', 'closed'])->default('entry');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('codcourse')
                ->references('codcourse')->on('system.courses')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->index(['codcourse', 'date']);
        });

        Schema::create('system.assistance', function (Blueprint $table) {
            $table->bigIncrements('codassistance');
            $table->unsignedBigInteger('codassistance_session');
            $table->unsignedBigInteger('codstudent');
            $table->timestamp('time_entry')->nullable();
            $table->timestamp('time_exit')->nullable();
            $table->enum('status', ['present', 'absent', 'late', 'justify'])->nullable();
            $table->enum('status_exit', ['present', 'early_exit'])->nullable();
            $table->text('observation')->nullable();
            $table->text('observation_exit')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('codassistance_session')
                ->references('codassistance_session')->on('system.assistance_session')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('codstudent')
                ->references('codstudent')->on('system.student')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->index('codassistance_session');
            $table->index('codstudent');
        });

        Schema::create('system.justification', function (Blueprint $table) {
            $table->bigIncrements('codjustification');
            $table->unsignedBigInteger('codstudent');
            $table->unsignedBigInteger('codcourse');
            $table->string('dni', 20);
            $table->text('reason');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('codstudent')
                ->references('codstudent')->on('system.student')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('codcourse')
                ->references('codcourse')->on('system.courses')
                ->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system.justification');
        Schema::dropIfExists('system.assistance');
        Schema::dropIfExists('system.assistance_session');
    }
};
