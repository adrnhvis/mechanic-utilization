<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('original_filename');
            $table->string('stored_path');
            $table->string('file_hash', 64)->index();
            $table->unsignedSmallInteger('period_year');
            $table->unsignedTinyInteger('period_month');
            $table->string('status', 30);
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('sheets_read')->default(0);
            $table->unsignedInteger('rows_read')->default(0);
            $table->unsignedInteger('work_logs_created')->default(0);
            $table->unsignedInteger('blocks_created')->default(0);
            $table->unsignedInteger('anomaly_count')->default(0);
            $table->text('warnings')->nullable();
            $table->text('error_message')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();

            $table->index(['period_year', 'period_month', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imports');
    }
};
