<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clustering_k_scores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clustering_run_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('k');
            $table->double('silhouette');
            $table->double('inertia');
            $table->boolean('is_selected')->default(false);
            $table->unique(['clustering_run_id', 'k']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clustering_k_scores');
    }
};
