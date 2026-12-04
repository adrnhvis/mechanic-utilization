<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clustering_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clustering_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clustering_centroid_id')->constrained()->cascadeOnDelete();
            $table->string('period_key', 10);
            $table->date('period_start');
            $table->date('period_end');
            $table->text('feature_values');
            $table->double('silhouette_sample');
            $table->double('distance_to_centroid');
            $table->boolean('is_censored')->default(false);
            $table->boolean('is_outlier')->default(false);
            $table->unique(['clustering_run_id', 'period_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clustering_results');
    }
};
