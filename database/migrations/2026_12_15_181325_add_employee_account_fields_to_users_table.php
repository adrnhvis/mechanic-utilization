<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // manager = akun SOH yang boleh masuk panel web; employee = akun aplikasi karyawan (mobile saja).
            $table->string('role', 20)->default('manager')->after('email')->index();
            $table->boolean('is_active')->default(true)->after('role');

            // Satu mekanik maksimal punya satu akun. Menghapus mekanik tidak menghapus akun, hanya melepas tautan.
            $table->foreignId('mechanic_id')->nullable()->unique()->after('is_active')
                ->constrained('mechanics')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('mechanic_id');
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
