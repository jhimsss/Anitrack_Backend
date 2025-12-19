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
        Schema::create('farms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farmer_id')->constrained('users');

            $table->string('farm_name');
            $table->decimal('total_area', 8, 2);
            $table->enum('soil_type', ['clay', 'loam', 'sandy', 'clay_loam', 'silty_loam']);
            $table->string('rice_variety');
            $table->enum('water_source', ['irrigation', 'rainfed', 'deep_well', 'river']);

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->json('boundary_coordinates')->nullable();

            $table->decimal('elevation', 6, 2)->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['latitude', 'longitude']);
            $table->index(['farmer_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('farms');
    }
};
