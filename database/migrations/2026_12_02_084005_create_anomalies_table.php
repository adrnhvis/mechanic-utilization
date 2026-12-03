<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anomalies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40)->index();
            $table->string('severity', 10);
            $table->string('sheet_name', 2)->nullable();
            $table->unsignedInteger('excel_row')->nullable();
            $table->date('work_date')->nullable()->index();
            $table->foreignId('work_log_id')->nullable()->constrained('work_logs')->cascadeOnDelete();
            $table->foreignId('job_block_id')->nullable()->constrained('job_blocks')->nullOnDelete();
            $table->foreignId('mechanic_id')->nullable()->constrained('mechanics')->nullOnDelete();
            $table->string('message', 500);
            $table->text('context')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anomalies');
    }
};
