<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit.audit_logs', function (Blueprint $table) {
            $table->bigIncrements('codaudit_log');
            $table->unsignedBigInteger('coduser')->nullable();
            $table->string('user_type', 100)->nullable();
            $table->string('action', 50);                    // CREATE, UPDATE, DELETE, LOGIN, ...
            $table->string('entity_type', 100)->nullable();  // modelo / tabla afectada
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->jsonb('old_values')->nullable();
            $table->jsonb('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('url', 500)->nullable();
            $table->string('method', 10)->nullable();
            $table->text('description')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->index('coduser');
            $table->index('action');
            $table->index(['entity_type', 'entity_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit.audit_logs');
    }
};
