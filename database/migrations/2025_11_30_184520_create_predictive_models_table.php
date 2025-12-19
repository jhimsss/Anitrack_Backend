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
        Schema::create('predictive_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained();
            $table->string('model_type');
            $table->json('parameters');
            $table->decimal('predicted_yield', 10, 2);
            $table->decimal('confidence_interval', 5, 2)->nullable();
            $table->date('prediction_date');
            $table->date('target_date');
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['farm_id', 'target_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('predictive_models');
    }
};
