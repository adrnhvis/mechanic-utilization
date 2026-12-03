<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_workloads', function (Blueprint $table) {
            $table->id();
            $table->date('work_date')->unique();
            $table->unsignedSmallInteger('period_year');
            $table->unsignedTinyInteger('period_month');
            $table->unsignedSmallInteger('iso_year');
            $table->unsignedTinyInteger('iso_week');
            $table->boolean('has_data')->default(false);
            $table->unsignedInteger('active_mo_count')->default(0);
            $table->unsignedInteger('vst_demand_minutes')->default(0);
            $table->unsignedInteger('vst_default_minutes')->default(0);
            $table->unsignedInteger('recorded_minutes')->default(0);
            $table->unsignedInteger('waiting_travel_minutes')->default(0);
            $table->unsignedInteger('waiting_travel_ratio_bp')->default(0);
            $table->unsignedInteger('backlog_pending_mo')->default(0);
            $table->unsignedInteger('backlog_vst_minutes')->default(0);
            $table->unsignedInteger('active_mechanic_count')->default(0);
            $table->unsignedInteger('billed_minutes')->default(0);
            $table->unsignedInteger('utilization_bp')->default(0);
            $table->boolean('is_censored')->default(false);
            $table->dateTime('built_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_workloads');
    }
};
