<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('db_connections', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('driver')->default('mysql');
            $table->string('host')->nullable()->default('127.0.0.1');
            $table->unsignedSmallInteger('port')->nullable()->default(3306);
            $table->string('database');
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            // Connection test tracking
            $table->string('last_status')->nullable();   // 'success' | 'error' | null
            $table->text('last_error')->nullable();
            $table->timestamp('tested_at')->nullable();
            $table->timestamps();
        });

        Schema::create('schemas', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('table_name');
            $table->foreignId('connection_id')->nullable()->constrained('db_connections')->nullOnDelete();
            $table->unsignedInteger('default_count')->default(50);
            $table->boolean('ignore_errors')->default(false);
            $table->json('fields')->default('[]');
            $table->timestamp('last_run')->nullable();
            $table->timestamps();
        });

        Schema::create('run_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schema_id')->nullable()->constrained('schemas')->nullOnDelete();
            $table->string('table_name');
            $table->unsignedInteger('records_inserted')->default(0);
            $table->string('status')->default('success');  // success | error
            $table->text('error_message')->nullable();
            $table->unsignedInteger('error_count')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('run_logs');
        Schema::dropIfExists('schemas');
        Schema::dropIfExists('db_connections');
    }
};
