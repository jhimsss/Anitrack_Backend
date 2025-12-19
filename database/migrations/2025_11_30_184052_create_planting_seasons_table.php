<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('planting_seasons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained();
            $table->string('season_name');
            $table->date('planting_date');
            $table->date('expected_harvest_date');
            $table->date('actual_harvest_date')->nullable();
            $table->enum('season_type', ['wet', 'dry']);
            $table->enum('status', ['planned', 'planted', 'growing', 'harvested', 'cancelled'])->default('planned');
            $table->decimal('seed_quantity', 8, 2);
            $table->decimal('fertilizer_used', 8, 2)->nullable();
            $table->decimal('pesticide_used', 8, 2)->nullable();
            $table->decimal('labor_cost', 10, 2)->nullable();
            $table->decimal('other_costs', 10, 2)->nullable();
            $table->timestamps();
            
            $table->index(['farm_id', 'status']);
            $table->index(['planting_date', 'expected_harvest_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('planting_seasons');
    }
};
