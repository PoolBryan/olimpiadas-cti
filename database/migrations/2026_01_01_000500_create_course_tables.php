<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cursos de preparación: cursos, matrículas, docentes por curso,
 * módulos de curso y notas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system.courses', function (Blueprint $table) {
            $table->bigIncrements('codcourse');
            $table->unsignedBigInteger('codlevel')->nullable();
            $table->string('name', 150)->nullable();
            $table->string('slug', 250)->nullable();
            $table->text('description')->nullable();
            $table->text('wallpaper')->nullable();
            $table->string('code', 10)->nullable(); // código usado por la sincronización externa
            $table->char('status', 1)->default('A');  // A = activo, I = inactivo
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('codlevel')
                ->references('codlevel')->on('main.level')
                ->nullOnDelete()->cascadeOnUpdate();
            $table->index('code');
        });

        Schema::create('system.enrollment', function (Blueprint $table) {
            $table->bigIncrements('codenrollment');
            $table->unsignedBigInteger('codstudent')->nullable();
            $table->unsignedBigInteger('codcourse')->nullable();
            $table->unsignedBigInteger('codperiod')->nullable();
            $table->char('status', 1)->default('A');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('codstudent')
                ->references('codstudent')->on('system.student')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('codcourse')
                ->references('codcourse')->on('system.courses')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('codperiod')
                ->references('codperiod')->on('system.period')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->index(['codcourse', 'codperiod']);
            $table->index('codstudent');
        });

        // Docentes / responsables asignados a cada curso
        Schema::create('system.user_course', function (Blueprint $table) {
            $table->bigIncrements('coduser_course');
            $table->unsignedBigInteger('codcourse');
            $table->unsignedBigInteger('coduser');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('codcourse')
                ->references('codcourse')->on('system.courses')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('coduser')
                ->references('coduser')->on('security.user')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->index('coduser');
        });

        Schema::create('system.course_modules', function (Blueprint $table) {
            $table->bigIncrements('codcourse_module');
            $table->unsignedBigInteger('codcourse');
            $table->string('name', 100);
            $table->smallInteger('order')->default(1);
            $table->char('status', 1)->default('A');
            $table->timestamps();

            $table->foreign('codcourse')
                ->references('codcourse')->on('system.courses')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->index('codcourse');
        });

        Schema::create('system.student_notes', function (Blueprint $table) {
            $table->bigIncrements('codnote');
            $table->unsignedBigInteger('codcourse_module');
            $table->unsignedBigInteger('codenrollment');
            $table->decimal('score', 4, 1)->nullable(); // NULL = no evaluado
            $table->timestamps();

            $table->unique(['codcourse_module', 'codenrollment']);
            $table->foreign('codcourse_module')
                ->references('codcourse_module')->on('system.course_modules')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('codenrollment')
                ->references('codenrollment')->on('system.enrollment')
                ->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system.student_notes');
        Schema::dropIfExists('system.course_modules');
        Schema::dropIfExists('system.user_course');
        Schema::dropIfExists('system.enrollment');
        Schema::dropIfExists('system.courses');
    }
};
