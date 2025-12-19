<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $constraints = DB::select("SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_NAME = 'users' AND CONSTRAINT_TYPE = 'CHECK'");
        $existing = array_column($constraints, 'CONSTRAINT_NAME');
        
        if (!in_array('chk_users_years_farming', $existing)) {
            DB::statement('ALTER TABLE users ADD CONSTRAINT chk_users_years_farming CHECK (years_farming >= 0)');
        }

        $constraints = DB::select("SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_NAME = 'farms' AND CONSTRAINT_TYPE = 'CHECK'");
        $existing = array_column($constraints, 'CONSTRAINT_NAME');
        
        if (!in_array('chk_farms_total_area', $existing)) {
            DB::statement('ALTER TABLE farms ADD CONSTRAINT chk_farms_total_area CHECK (total_area > 0)');
        }
        if (!in_array('chk_farms_latitude', $existing)) {
            DB::statement('ALTER TABLE farms ADD CONSTRAINT chk_farms_latitude CHECK (latitude BETWEEN -90 AND 90)');
        }
        if (!in_array('chk_farms_longitude', $existing)) {
            DB::statement('ALTER TABLE farms ADD CONSTRAINT chk_farms_longitude CHECK (longitude BETWEEN -180 AND 180)');
        }
        if (!in_array('chk_farms_elevation', $existing)) {
            DB::statement('ALTER TABLE farms ADD CONSTRAINT chk_farms_elevation CHECK (elevation >= 0)');
        }

        $constraints = DB::select("SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_NAME = 'planting_seasons' AND CONSTRAINT_TYPE = 'CHECK'");
        $existing = array_column($constraints, 'CONSTRAINT_NAME');
        
        if (!in_array('chk_planting_seasons_seed_quantity', $existing)) {
            DB::statement('ALTER TABLE planting_seasons ADD CONSTRAINT chk_planting_seasons_seed_quantity CHECK (seed_quantity > 0)');
        }
        if (!in_array('chk_planting_seasons_fertilizer_used', $existing)) {
            DB::statement('ALTER TABLE planting_seasons ADD CONSTRAINT chk_planting_seasons_fertilizer_used CHECK (fertilizer_used >= 0)');
        }
        if (!in_array('chk_planting_seasons_pesticide_used', $existing)) {
            DB::statement('ALTER TABLE planting_seasons ADD CONSTRAINT chk_planting_seasons_pesticide_used CHECK (pesticide_used >= 0)');
        }
        if (!in_array('chk_planting_seasons_labor_cost', $existing)) {
            DB::statement('ALTER TABLE planting_seasons ADD CONSTRAINT chk_planting_seasons_labor_cost CHECK (labor_cost >= 0)');
        }
        if (!in_array('chk_planting_seasons_other_costs', $existing)) {
            DB::statement('ALTER TABLE planting_seasons ADD CONSTRAINT chk_planting_seasons_other_costs CHECK (other_costs >= 0)');
        }
        if (!in_array('chk_planting_seasons_dates', $existing)) {
            DB::statement('ALTER TABLE planting_seasons ADD CONSTRAINT chk_planting_seasons_dates CHECK (expected_harvest_date > planting_date)');
        }
        if (!in_array('chk_planting_seasons_actual_harvest', $existing)) {
            DB::statement('ALTER TABLE planting_seasons ADD CONSTRAINT chk_planting_seasons_actual_harvest CHECK (actual_harvest_date IS NULL OR actual_harvest_date >= planting_date)');
        }

        $constraints = DB::select("SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_NAME = 'harvests' AND CONSTRAINT_TYPE = 'CHECK'");
        $existing = array_column($constraints, 'CONSTRAINT_NAME');
        
        if (!in_array('chk_harvests_yield_kg', $existing)) {
            DB::statement('ALTER TABLE harvests ADD CONSTRAINT chk_harvests_yield_kg CHECK (yield_kg >= 0)');
        }
        if (!in_array('chk_harvests_yield_per_hectare', $existing)) {
            DB::statement('ALTER TABLE harvests ADD CONSTRAINT chk_harvests_yield_per_hectare CHECK (yield_per_hectare >= 0)');
        }
        if (!in_array('chk_harvests_moisture_content', $existing)) {
            DB::statement('ALTER TABLE harvests ADD CONSTRAINT chk_harvests_moisture_content CHECK (moisture_content BETWEEN 0 AND 100)');
        }
        if (!in_array('chk_harvests_market_price', $existing)) {
            DB::statement('ALTER TABLE harvests ADD CONSTRAINT chk_harvests_market_price CHECK (market_price >= 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS chk_users_years_farming');

        DB::statement('ALTER TABLE farms DROP CONSTRAINT IF EXISTS chk_farms_total_area');
        DB::statement('ALTER TABLE farms DROP CONSTRAINT IF EXISTS chk_farms_latitude');
        DB::statement('ALTER TABLE farms DROP CONSTRAINT IF EXISTS chk_farms_longitude');
        DB::statement('ALTER TABLE farms DROP CONSTRAINT IF EXISTS chk_farms_elevation');

        DB::statement('ALTER TABLE planting_seasons DROP CONSTRAINT IF EXISTS chk_planting_seasons_seed_quantity');
        DB::statement('ALTER TABLE planting_seasons DROP CONSTRAINT IF EXISTS chk_planting_seasons_fertilizer_used');
        DB::statement('ALTER TABLE planting_seasons DROP CONSTRAINT IF EXISTS chk_planting_seasons_pesticide_used');
        DB::statement('ALTER TABLE planting_seasons DROP CONSTRAINT IF EXISTS chk_planting_seasons_labor_cost');
        DB::statement('ALTER TABLE planting_seasons DROP CONSTRAINT IF EXISTS chk_planting_seasons_other_costs');
        DB::statement('ALTER TABLE planting_seasons DROP CONSTRAINT IF EXISTS chk_planting_seasons_dates');
        DB::statement('ALTER TABLE planting_seasons DROP CONSTRAINT IF EXISTS chk_planting_seasons_actual_harvest');

        DB::statement('ALTER TABLE harvests DROP CONSTRAINT IF EXISTS chk_harvests_yield_kg');
        DB::statement('ALTER TABLE harvests DROP CONSTRAINT IF EXISTS chk_harvests_yield_per_hectare');
        DB::statement('ALTER TABLE harvests DROP CONSTRAINT IF EXISTS chk_harvests_moisture_content');
        DB::statement('ALTER TABLE harvests DROP CONSTRAINT IF EXISTS chk_harvests_market_price');
    }
};
