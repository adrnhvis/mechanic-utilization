<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('job_block_code', 120)->unique();
            $table->string('display_job_id', 30);
            $table->foreignId('import_id')->nullable()->constrained()->nullOnDelete();
            $table->date('work_date');
            $table->unsignedSmallInteger('period_year');
            $table->unsignedTinyInteger('period_month');
            $table->string('shift', 10)->nullable();
            $table->foreignId('mechanic_id')->constrained('mechanics');
            $table->string('mo_number')->index();
            $table->string('unit_number')->nullable();
            $table->unsignedInteger('seq');
            $table->unsignedInteger('entry_count')->default(0);
            $table->dateTime('first_start_at')->nullable();
            $table->dateTime('last_finish_at')->nullable();
            $table->unsignedInteger('total_minutes')->default(0);
            $table->unsignedInteger('vst_excel_minutes')->nullable();
            $table->unsignedInteger('vst_excel_count')->default(0);
            $table->unsignedInteger('vst_manual_minutes')->nullable();
            $table->foreignId('vst_manual_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('vst_manual_at')->nullable();
            $table->string('block_status', 10)->nullable();
            $table->boolean('exceeds_shift_limit')->default(false);
            $table->timestamps();

            $table->index(['work_date', 'mechanic_id']);
            $table->index(['work_date', 'shift', 'mechanic_id', 'seq']);
            $table->index(['period_year', 'period_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_blocks');
    }
};
