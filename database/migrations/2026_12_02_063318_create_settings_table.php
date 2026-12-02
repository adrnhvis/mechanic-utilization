<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('weekly_fee_rupiah')->default(66000000);
            $table->unsignedInteger('mechanics_per_shift')->default(2);
            $table->unsignedInteger('minutes_per_shift')->default(480);
            $table->unsignedInteger('shifts_per_day')->default(3);
            $table->unsignedInteger('days_per_week')->default(7);
            $table->unsignedInteger('default_vst_minutes')->default(180);
            $table->unsignedInteger('target_utilization_bp')->default(8000);
            $table->string('day_basis', 10)->default('covered');
            $table->unsignedInteger('metrics_version')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
