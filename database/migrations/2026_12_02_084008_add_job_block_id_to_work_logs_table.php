<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_logs', function (Blueprint $table) {
            $table->foreignId('job_block_id')->nullable()->after('import_id')->constrained('job_blocks')->nullOnDelete();
            $table->index('job_block_id');
        });
    }

    public function down(): void
    {
        Schema::table('work_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('job_block_id');
        });
    }
};
