<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clustering_runs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('unit', 10);
            $table->date('date_from');
            $table->date('date_to');
            $table->boolean('exclude_incomplete');
            $table->text('requested_features');
            $table->text('used_features')->nullable();
            $table->text('dropped_features')->nullable();
            $table->unsignedInteger('k_max_effective')->nullable();
            $table->unsignedInteger('n_points')->nullable();
            $table->unsignedInteger('selected_k')->nullable();
            $table->string('selection_reason', 20)->nullable();
            $table->double('silhouette')->nullable();
            $table->string('quality_flag', 10)->nullable();
            $table->unsignedInteger('random_state');
            $table->unsignedInteger('n_init');
            $table->text('settings_snapshot');
            $table->text('scaler_mean')->nullable();
            $table->text('scaler_scale')->nullable();
            $table->text('warnings')->nullable();
            $table->string('schema_version', 20)->nullable();
            $table->string('script_version', 20)->nullable();
            $table->string('sklearn_version', 20)->nullable();
            $table->string('error_code', 30)->nullable();
            $table->text('error_message')->nullable();
            $table->integer('exit_code')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clustering_runs');
    }
};
