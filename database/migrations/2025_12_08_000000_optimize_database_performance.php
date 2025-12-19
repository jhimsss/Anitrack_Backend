<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('farms', function (Blueprint $table) {
            $table->index(['farmer_id', 'is_active'], 'idx_farms_farmer_active');
            
            if (DB::getDriverName() !== 'sqlite') {
                DB::statement('ALTER TABLE farms ADD SPATIAL INDEX `idx_farms_location` (latitude, longitude)');
            }
        });

        Schema::table('harvests', function (Blueprint $table) {
            $table->index('harvest_date', 'idx_harvests_date');
            
            $table->index(['quality_grade', 'yield_kg'], 'idx_harvests_quality_yield');
            
            $table->index(
                ['farm_id', 'harvest_date', 'yield_kg'], 
                'idx_harvests_farm_date_yield'
            );
        });

        Schema::table('planting_seasons', function (Blueprint $table) {
            $table->index(
                ['farm_id', 'start_date', 'end_date', 'status'],
                'idx_planting_seasons_farm_dates_status'
            );
        });

        if (!Schema::hasTable('harvest_analytics')) {
            Schema::create('harvest_analytics', function (Blueprint $table) {
                $table->id();
                $table->foreignId('farm_id')->constrained()->onDelete('cascade');
                $table->year('harvest_year');
                $table->string('rice_variety');
                $table->decimal('total_yield_kg', 10, 2);
                $table->decimal('avg_yield_per_ha', 10, 2);
                $table->decimal('avg_market_price', 10, 2);
                $table->integer('harvest_count');
                $table->timestamps();
                
                $table->unique(['farm_id', 'harvest_year', 'rice_variety'], 'idx_harvest_analytics_composite');
            });
        }

        if (DB::getDriverName() !== 'sqlite') {
            DB::unprepared('DROP PROCEDURE IF EXISTS refresh_harvest_analytics');
            
            DB::unprepared('CREATE PROCEDURE refresh_harvest_analytics()
            BEGIN
                -- Truncate the analytics table
                TRUNCATE TABLE harvest_analytics;
                
                -- Repopulate with fresh data
                INSERT INTO harvest_analytics (
                    farm_id, 
                    harvest_year, 
                    rice_variety, 
                    total_yield_kg, 
                    avg_yield_per_ha, 
                    avg_market_price, 
                    harvest_count,
                    created_at,
                    updated_at
                )
                SELECT 
                    f.id as farm_id,
                    YEAR(h.harvest_date) as harvest_year,
                    f.rice_variety,
                    SUM(h.yield_kg) as total_yield_kg,
                    SUM(h.yield_kg) / f.total_area as avg_yield_per_ha,
                    AVG(COALESCE(h.market_price, 0)) as avg_market_price,
                    COUNT(*) as harvest_count,
                    NOW(),
                    NOW()
                FROM 
                    farms f
                JOIN 
                    planting_seasons ps ON ps.farm_id = f.id
                JOIN 
                    harvests h ON h.planting_season_id = ps.id
                WHERE 
                    h.deleted_at IS NULL
                    AND ps.deleted_at IS NULL
                    AND f.deleted_at IS NULL
                GROUP BY 
                    f.id, YEAR(h.harvest_date), f.rice_variety, f.total_area;
            END');
        }

        if (DB::getDriverName() !== 'sqlite') {
            DB::unprepared('DROP EVENT IF EXISTS daily_harvest_analytics_refresh');
            
            DB::unprepared('CREATE EVENT IF NOT EXISTS daily_harvest_analytics_refresh
            ON SCHEDULE EVERY 1 DAY
            STARTS CURRENT_TIMESTAMP
            DO
                CALL refresh_harvest_analytics();');
        }

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE farms ADD FULLTEXT INDEX `ft_farms_search` (farm_name, rice_variety, soil_type)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::table('farms', function (Blueprint $table) {
            $table->dropIndex('idx_farms_farmer_active');
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropIndex('idx_farms_location');
            }
        });

        Schema::table('harvests', function (Blueprint $table) {
            $table->dropIndex('idx_harvests_date');
            $table->dropIndex('idx_harvests_quality_yield');
            $table->dropIndex('idx_harvests_farm_date_yield');
        });

        Schema::table('planting_seasons', function (Blueprint $table) {
            $table->dropIndex('idx_planting_seasons_farm_dates_status');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE farms DROP INDEX ft_farms_search');
        }

        Schema::dropIfExists('harvest_analytics');

        if (DB::getDriverName() !== 'sqlite') {
            DB::unprepared('DROP PROCEDURE IF EXISTS refresh_harvest_analytics');
            DB::unprepared('DROP EVENT IF EXISTS daily_harvest_analytics_refresh');
        }
    }
};
