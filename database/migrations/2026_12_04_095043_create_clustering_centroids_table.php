<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clustering_centroids', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clustering_run_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('cluster_index');
            $table->unsignedInteger('label_rank');
            $table->string('label', 20);
            $table->unsignedInteger('member_count');
            $table->text('centroid_scaled');
            $table->text('centroid_raw');
            $table->unsignedInteger('mean_vst_demand_minutes');
            $table->unsignedInteger('mean_backlog_vst_minutes');
            $table->unsignedInteger('need_minutes');
            $table->unsignedInteger('mechanics_per_day_needed');
            $table->unsignedInteger('mechanics_per_shift_needed');
            $table->unsignedInteger('contract_mechanics_per_shift');
            $table->integer('gap_vs_contract');
            $table->unsignedInteger('censored_share_bp');
            $table->unsignedInteger('default_vst_share_bp');
            $table->double('max_member_distance');
            $table->unique(['clustering_run_id', 'label_rank']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clustering_centroids');
    }
};
