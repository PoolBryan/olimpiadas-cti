<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seguridad: perfiles (roles), módulos del menú, permisos y usuarios.
 *
 * Reglas de permisos (ver CheckModulePermission):
 *  - Cada módulo "hoja" tiene route = '<prefijo>.list' (ej. 'school.list').
 *  - Sus permisos se nombran '<acción> <módulo>' con acción en
 *    listar | crear | editar | eliminar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security.profile', function (Blueprint $table) {
            $table->bigIncrements('codprofile');
            $table->string('name_large');
            $table->string('name_short');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('security.modules', function (Blueprint $table) {
            $table->bigIncrements('codmodule');
            $table->unsignedBigInteger('codmodule_parent')->nullable();
            $table->integer('cod_system')->nullable();
            $table->string('name_large')->nullable();
            $table->string('name_short')->nullable();
            $table->integer('order')->nullable();
            $table->string('route')->nullable();
            $table->string('icon')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('codmodule_parent', 'fk_modules_parent')
                ->references('codmodule')->on('security.modules')
                ->restrictOnDelete();
            $table->index('route', 'idx_modules_route');
        });

        Schema::create('security.permissions', function (Blueprint $table) {
            $table->bigIncrements('codpermission');
            $table->unsignedBigInteger('codmodule');
            $table->string('name', 100)->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('codmodule', 'fk_permissions_module')
                ->references('codmodule')->on('security.modules')
                ->restrictOnDelete();
            $table->index('codmodule');
        });

        Schema::create('security.profile_permissions', function (Blueprint $table) {
            $table->bigIncrements('codprofile_permission');
            $table->unsignedBigInteger('codprofile');
            $table->unsignedBigInteger('codpermission');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('codprofile', 'fk_profile_permissions_profile')
                ->references('codprofile')->on('security.profile')
                ->restrictOnDelete();
            $table->foreign('codpermission', 'fk_profile_permissions_permission')
                ->references('codpermission')->on('security.permissions')
                ->restrictOnDelete();
            $table->index('codprofile');
            $table->index('codpermission');
        });

        Schema::create('security.user', function (Blueprint $table) {
            $table->bigIncrements('coduser');
            $table->unsignedBigInteger('codprofile');
            $table->unsignedBigInteger('codperson');
            $table->string('username', 50)->unique();
            $table->string('password');
            $table->rememberToken();
            $table->char('is_active', 1)->default('Y');
            $table->char('is_super', 1)->default('N');
            $table->boolean('must_change_password')->default(true);
            $table->integer('login_attempts')->default(0);
            $table->timestampTz('locked_until')->nullable();
            $table->timestampTz('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();

            // Carné / fotocheck del personal (PDF en el servidor de archivos)
            $table->string('carnet')->nullable();
            $table->string('carnet_server', 20)->nullable()->default('primary');

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->foreign('codprofile', 'fk_user_profile')
                ->references('codprofile')->on('security.profile')->restrictOnDelete();
            $table->foreign('codperson', 'fk_user_person')
                ->references('codperson')->on('main.person')->restrictOnDelete();
            $table->foreign('created_by', 'fk_user_created_by')
                ->references('coduser')->on('security.user')->nullOnDelete();
            $table->foreign('updated_by', 'fk_user_updated_by')
                ->references('coduser')->on('security.user')->nullOnDelete();
            $table->foreign('deleted_by', 'fk_user_deleted_by')
                ->references('coduser')->on('security.user')->nullOnDelete();

            $table->index('codprofile', 'idx_user_codprofile');
            $table->index('codperson', 'idx_user_codperson');
            $table->index('is_active', 'idx_user_is_active');
        });

        DB::statement("ALTER TABLE security.user ADD CONSTRAINT user_is_active_check CHECK (is_active IN ('Y','N'))");
        DB::statement("ALTER TABLE security.user ADD CONSTRAINT user_is_super_check CHECK (is_super IN ('Y','N'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('security.user');
        Schema::dropIfExists('security.profile_permissions');
        Schema::dropIfExists('security.permissions');
        Schema::dropIfExists('security.modules');
        Schema::dropIfExists('security.profile');
    }
};
