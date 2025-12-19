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
        Schema::dropIfExists('weather_data');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('weather_data', function (Blueprint $table) {
            $table->id();
            $table->string('municipality');
            $table->string('province');
            $table->date('date');
            $table->decimal('temperature_max', 4, 1);
            $table->decimal('temperature_min', 4, 1);
            $table->decimal('rainfall', 6, 1);
            $table->decimal('humidity', 5, 2);
            $table->timestamps();
            
            $table->index(['municipality', 'date']);
            $table->unique(['municipality', 'province', 'date']);
        });
    }
};
