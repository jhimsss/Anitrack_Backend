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
         Schema::create('harvests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('planting_season_id')->constrained();
            $table->foreignId('farm_id')->constrained();
            $table->date('harvest_date');
            $table->decimal('yield_kg', 10, 2);
            $table->decimal('yield_per_hectare', 8, 2);
            $table->decimal('moisture_content', 5, 2)->nullable();
            $table->enum('quality_grade', ['premium', 'grade_1', 'grade_2', 'rejected'])->default('grade_1');
            $table->decimal('market_price', 8, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['farm_id', 'harvest_date']);
            $table->index('yield_per_hectare');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('harvests');
    }
};
