<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->constrained()->cascadeOnDelete();
            // job_block_id ditambahkan di FEAT-04 (migration terpisah), setelah tabel job_blocks dibuat.
            $table->string('sheet_name', 2);
            $table->unsignedInteger('excel_row');
            $table->unsignedInteger('row_seq');
            $table->date('work_date');
            $table->unsignedSmallInteger('period_year');
            $table->unsignedTinyInteger('period_month');
            $table->unsignedSmallInteger('iso_year');
            $table->unsignedTinyInteger('iso_week');
            $table->string('shift', 10)->nullable();
            $table->foreignId('mechanic_id')->nullable()->constrained('mechanics')->nullOnDelete();
            $table->string('mechanic_raw')->nullable();
            $table->string('unit_number')->nullable();
            $table->string('mo_number')->nullable();
            $table->string('function_group')->nullable();
            $table->string('job_category')->nullable();
            $table->text('description')->nullable();
            $table->text('remarks')->nullable();
            $table->unsignedInteger('vst_raw_minutes')->nullable();
            $table->unsignedInteger('start_minute')->nullable();
            $table->unsignedInteger('finish_minute')->nullable();
            $table->dateTime('start_at')->nullable();
            $table->dateTime('finish_at')->nullable();
            $table->unsignedInteger('duration_minutes')->default(0);
            $table->boolean('is_duration_valid')->default(false);
            $table->text('carried_fields')->nullable();
            $table->string('status_hit', 10)->nullable();
            $table->string('pending_reason_hit', 20)->nullable();
            $table->boolean('negation_hit')->default(false);
            $table->boolean('is_waiting_travel')->default(false);
            $table->text('parse_notes')->nullable();
            $table->timestamps();

            $table->index('work_date');
            $table->index('mo_number');
            $table->index(['mechanic_id', 'work_date']);
            $table->index(['work_date', 'shift', 'mechanic_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_logs');
    }
};
