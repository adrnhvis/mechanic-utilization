<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->string('mo_number')->unique();
            $table->string('unit_number')->nullable();
            $table->string('current_status', 10);
            $table->string('current_pending_reason', 20)->nullable();
            $table->date('first_work_date');
            $table->date('last_work_date');
            $table->date('status_date')->nullable();
            $table->unsignedInteger('total_minutes')->default(0);
            $table->unsignedInteger('block_count')->default(0);
            $table->unsignedInteger('mechanic_count')->default(0);
            $table->unsignedInteger('entry_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_orders');
    }
};
