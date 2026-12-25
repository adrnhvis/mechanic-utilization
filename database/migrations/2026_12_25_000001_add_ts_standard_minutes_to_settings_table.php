<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            // Standar jam troubleshooting (T/S) untuk panel T/S vs Standar di dashboard.
            $table->unsignedInteger('ts_standard_minutes')->default(180)->after('default_vst_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn('ts_standard_minutes');
        });
    }
};
