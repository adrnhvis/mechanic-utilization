<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('imports', function (Blueprint $table) {
            // excel = unggahan Daily Report, manual = entri yang dibuat lewat halaman Input Kerja.
            $table->string('source', 20)->default('excel')->after('user_id')->index();

            // Entri manual tidak punya berkas. Kolom file dibuat nullable agar tidak mengarang path/hash.
            $table->string('original_filename')->nullable()->change();
            $table->string('stored_path')->nullable()->change();
            $table->string('file_hash', 64)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('imports', function (Blueprint $table) {
            $table->dropIndex(['source']);
            $table->dropColumn('source');
        });

        // Nullability tidak dikembalikan: baris manual bisa berisi null dan akan menggagalkan rollback.
    }
};
