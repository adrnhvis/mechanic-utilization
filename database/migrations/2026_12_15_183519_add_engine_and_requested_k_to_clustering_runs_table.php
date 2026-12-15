<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clustering_runs', function (Blueprint $table): void {
            // python = mesin skrip lama (pemilihan k otomatis); php = mesin php-kmeans (k dipilih pengguna).
            $table->string('engine', 10)->default('python')->after('unit');
            // k yang dipilih manusia di halaman K-Means v2. Null pada run mesin lama.
            $table->unsignedInteger('requested_k')->nullable()->after('selected_k');
        });
    }

    public function down(): void
    {
        Schema::table('clustering_runs', function (Blueprint $table): void {
            $table->dropColumn(['engine', 'requested_k']);
        });
    }
};
