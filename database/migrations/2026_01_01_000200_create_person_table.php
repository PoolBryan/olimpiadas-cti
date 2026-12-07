<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Personas: base de usuarios, estudiantes y participantes universitarios.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('main.person', function (Blueprint $table) {
            $table->bigIncrements('codperson');
            $table->unsignedBigInteger('codtd_identify')->nullable();
            $table->integer('codubigeo')->nullable();
            $table->unsignedBigInteger('codgender')->nullable();
            $table->unsignedBigInteger('codcivil_status')->nullable();
            $table->string('identify_number', 20);
            $table->string('firstname');
            $table->string('lastname_father');
            $table->string('lastname_mom');
            $table->string('address')->nullable();
            $table->string('department')->nullable();
            $table->string('province')->nullable();
            $table->string('district')->nullable();
            $table->string('phone', 80)->nullable();
            $table->string('email', 90)->nullable();
            $table->date('birthday')->nullable();
            $table->string('nationality')->nullable();

            // Foto (guardada en el servidor de archivos)
            $table->string('photo')->nullable();
            $table->string('photo_server', 20)->nullable()->default('primary');
            $table->boolean('photo_authorization')->default(false);
            $table->timestamp('photo_authorization_date')->nullable();
            $table->string('photo_authorization_ip', 100)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('codtd_identify', 'fk_person_td_identify')
                ->references('codtd_identify')->on('main.td_identify')->nullOnDelete();
            $table->foreign('codgender', 'fk_person_gender')
                ->references('codgender')->on('main.gender')->nullOnDelete();
            $table->foreign('codcivil_status', 'fk_person_civil_status')
                ->references('codcivil_status')->on('main.civil_status')->nullOnDelete();

            $table->index('identify_number', 'idx_person_identify_number');
            $table->index(['lastname_father', 'lastname_mom', 'firstname'], 'idx_person_fullname');
        });

        DB::statement('CREATE UNIQUE INDEX person_identify_number_unique ON main.person (identify_number) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('main.person');
    }
};
