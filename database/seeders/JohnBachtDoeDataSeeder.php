<?php

namespace Database\Seeders;

use App\Models\Farm;
use App\Models\PlantingSeason;
use App\Models\Harvest;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JohnBachtDoeDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $farmerId = 14;
        
        $farmer = DB::table('users')
            ->where('id', $farmerId)
            ->where('role', 'farmer')
            ->first();
            
        if (!$farmer) {
            $this->command->error("Farmer with ID {$farmerId} does not exist or is not a farmer. Please run the DatabaseSeeder first.");
            return;
        }

        $farms = [
            [
                'farm_name' => 'Doe Family Rice Fields',
                'total_area' => 5.5,
                'soil_type' => 'clay_loam',
                'rice_variety' => 'NSIC Rc 222',
                'water_source' => 'irrigation',
                'latitude' => 14.676041,
                'longitude' => 121.043700,
                'elevation' => 25.5,
                'is_active' => true,
            ],
            [
                'farm_name' => 'Bacht Upland Rice Farm',
                'total_area' => 3.2,
                'soil_type' => 'loam',
                'rice_variety' => 'NSIC Rc 160',
                'water_source' => 'rainfed',
                'latitude' => 14.686041,
                'longitude' => 121.063700,
                'elevation' => 35.2,
                'is_active' => true,
            ],
            [
                'farm_name' => 'Doe River Valley',
                'total_area' => 8.0,
                'soil_type' => 'silty_loam',
                'rice_variety' => 'NSIC Rc 216',
                'water_source' => 'river',
                'latitude' => 14.696041,
                'longitude' => 121.053700,
                'elevation' => 18.7,
                'is_active' => true,
            ],
        ];

        $createdFarms = [];
        foreach ($farms as $farmData) {
            $farm = Farm::create(array_merge($farmData, [
                'farmer_id' => $farmerId,
                'boundary_coordinates' => $this->generateBoundaryCoordinates(
                    $farmData['latitude'], 
                    $farmData['longitude'],
                    $farmData['total_area']
                ),
                'created_at' => now(),
                'updated_at' => now(),
            ]));
            $createdFarms[] = $farm;
        }

        foreach ($createdFarms as $farm) {
            $currentYear = (int)date('Y');
            
            for ($year = $currentYear - 2; $year <= $currentYear; $year++) {
                $this->createSeasonAndHarvest($farm, $year, 'wet');
                
                if ($year < $currentYear) { 
                    $this->createSeasonAndHarvest($farm, $year, 'dry');
                }
            }
        }
    }

    /**
     * Generate boundary coordinates for a farm
     */
    private function generateBoundaryCoordinates($lat, $lng, $area): array
    {
        $latOffset = sqrt($area) * 0.01; 
        $lngOffset = $latOffset / cos(deg2rad($lat));
        
        return [
            'type' => 'Polygon',
            'coordinates' => [
                [
                    [$lng - $lngOffset, $lat - $latOffset], 
                    [$lng + $lngOffset, $lat - $latOffset], 
                    [$lng + $lngOffset, $lat + $latOffset], 
                    [$lng - $lngOffset, $lat + $latOffset], 
                    [$lng - $lngOffset, $lat - $latOffset], 
                ]
            ]
        ];
    }

    /**
     * Create a planting season and harvest for a farm
     */
    private function createSeasonAndHarvest($farm, int $year, string $seasonType): void
    {
        $isWetSeason = $seasonType === 'wet';
        $seasonName = ($isWetSeason ? 'Wet' : 'Dry') . ' Season ' . $year;
        
        if ($isWetSeason) {
            $plantingDate = Carbon::create($year, 6, 1);
            $harvestDate = Carbon::create($year, 11, 15);
        } else {
            $plantingDate = Carbon::create($year, 12, 1);
            $harvestDate = Carbon::create($year + 1, 5, 15);
        }
        
        $plantingDate->addDays(rand(0, 30));
        $harvestDate->addDays(rand(-15, 15));
        
        $plantingSeason = PlantingSeason::create([
            'farm_id' => $farm->id,
            'season_name' => $seasonName,
            'planting_date' => $plantingDate,
            'expected_harvest_date' => $harvestDate,
            'actual_harvest_date' => $harvestDate->copy()->addDays(rand(-5, 5)),
            'season_type' => $seasonType,
            'status' => $harvestDate->isPast() ? 'harvested' : ($plantingDate->isPast() ? 'growing' : 'planned'),
            'seed_quantity' => $farm->total_area * (rand(80, 120) / 10), 
            'fertilizer_used' => $farm->total_area * (rand(100, 150) / 10), 
            'pesticide_used' => $farm->total_area * (rand(1, 3) / 10), 
            'labor_cost' => $farm->total_area * rand(800, 1200), 
            'other_costs' => $farm->total_area * rand(200, 500), 
            'variety' => $farm->rice_variety,
            'target_planting_date' => $plantingDate->copy()->subDays(rand(5, 15)),
            'actual_planting_date' => $plantingDate,
            'target_harvest_date' => $harvestDate,
            'risk_score' => rand(10, 80) / 10, 
            'recommendation_summary' => $this->getRandomRecommendation($farm, $seasonType),
            'created_at' => $plantingDate,
            'updated_at' => $harvestDate,
        ]);

        if ($harvestDate->isPast()) {
            $yieldPerHectare = $this->getRandomYield($farm, $seasonType);
            $totalYield = $yieldPerHectare * $farm->total_area;
            
            Harvest::create([
                'planting_season_id' => $plantingSeason->id,
                'farm_id' => $farm->id,
                'harvest_date' => $plantingSeason->actual_harvest_date,
                'yield_kg' => $totalYield,
                'yield_per_hectare' => $yieldPerHectare,
                'moisture_content' => rand(120, 180) / 10, 
                'quality_grade' => $this->getRandomQualityGrade($yieldPerHectare),
                'market_price' => $this->getMarketPrice($plantingSeason->actual_harvest_date),
                'notes' => $this->getRandomHarvestNotes($farm, $plantingSeason, $yieldPerHectare),
                'created_at' => $plantingSeason->actual_harvest_date,
                'updated_at' => $plantingSeason->actual_harvest_date,
            ]);
        }
    }

    /**
     * Get a random yield based on farm and season
     */
    private function getRandomYield($farm, $seasonType): float
    {
        $baseYield = 3000; 
        
        $seasonFactor = $seasonType === 'wet' ? 1.1 : 1.0; 
        
        $waterFactor = 1.0;
        if ($farm->water_source === 'irrigation') {
            $waterFactor = 1.15;
        } elseif ($farm->water_source === 'rainfed') {
            $waterFactor = 0.9;
        }
        
        $randomFactor = 0.9 + (rand(0, 20) / 100); 
        
        return round($baseYield * $seasonFactor * $waterFactor * $randomFactor, 2);
    }
    
    /**
     * Get a random quality grade based on yield
     */
    private function getRandomQualityGrade($yieldPerHectare): string
    {
        $grades = ['premium', 'grade_1', 'grade_2', 'rejected'];
        $weights = [
            [3500, 0.2, 0.6, 0.15, 0.05],  
            [3000, 0.1, 0.5, 0.3, 0.1],   
            [2500, 0.05, 0.3, 0.5, 0.15], 
            [0, 0.0, 0.1, 0.6, 0.3]       
        ];
        
        $selectedWeights = [0.0, 0.0, 0.0, 0.0];
        foreach ($weights as $row) {
            if ($yieldPerHectare >= $row[0]) {
                $selectedWeights = array_slice($row, 1);
                break;
            }
        }
        
        $rand = rand(0, 100) / 100;
        $cumulative = 0;
        
        foreach ($selectedWeights as $i => $weight) {
            $cumulative += $weight;
            if ($rand <= $cumulative) {
                return $grades[$i];
            }
        }
        
        return 'grade_1'; 
    }
    
    /**
     * Get market price based on date (seasonal variation)
     */
    private function getMarketPrice($date): float
    {
        $month = (int)$date->format('n');
        $basePrice = 20.0; 
        
        $seasonalAdjustment = [
            1 => 1.2,  
            2 => 1.15,
            3 => 1.1,
            4 => 1.05,
            5 => 1.0,
            6 => 0.95,
            7 => 0.9,  
            8 => 0.92,
            9 => 0.95,
            10 => 1.0,
            11 => 1.1,
            12 => 1.15, 
        ];
        
        $price = $basePrice * $seasonalAdjustment[$month];
        
        $price *= (0.95 + (rand(0, 10) / 100)); 
        
        return round($price, 2);
    }
    
    /**
     * Generate harvest notes
     */
    private function getRandomHarvestNotes($farm, $plantingSeason, $yieldPerHectare): string
    {
        $yieldCategory = $yieldPerHectare > 3500 ? 'excellent' : 
                        ($yieldPerHectare > 3000 ? 'good' : 
                        ($yieldPerHectare > 2500 ? 'average' : 'below average'));
        
        $notes = [
            "Harvest completed successfully with {$yieldCategory} yields.",
            "Weather conditions were favorable throughout the growing season.",
            "Some pest issues were noted mid-season but were effectively managed.",
            "The new irrigation system improved water efficiency by approximately 15%.",
            "Applied organic fertilizers which improved soil health.",
            "Harvest delayed by one week due to unseasonal rainfall.",
            "Used integrated pest management to reduce pesticide use by 20%.",
            "The new rice variety showed good resistance to common diseases.",
            "Yield was impacted by a brief drought period in the middle of the season.",
            "Harvest quality was better than expected despite challenging weather conditions.",
        ];
        
        shuffle($notes);
        $selectedNotes = array_slice($notes, 0, rand(2, 4));
        
        return implode("\n", $selectedNotes);
    }
    
    /**
     * Get a random recommendation based on farm and season
     */
    private function getRandomRecommendation($farm, $seasonType): string
    {
        $recommendations = [
            "Consider applying nitrogen-rich fertilizer during the tillering stage for optimal growth.",
            "Monitor for common pests like rice stem borers and apply appropriate control measures if detected.",
            "Maintain proper water level of 3-5 cm during the vegetative stage.",
            "Schedule soil testing before the next planting season to adjust fertilizer application.",
            "Consider crop rotation with legumes to improve soil nitrogen content.",
            "Apply potassium fertilizer to improve grain filling and quality.",
            "Monitor for signs of rice blast disease, especially during wet conditions.",
            "Consider using certified seeds for better yield and disease resistance.",
            "Implement proper drainage to prevent waterlogging during heavy rains.",
            "Apply appropriate herbicides for effective weed control during the first 30-40 days.",
        ];
        
        shuffle($recommendations);
        return implode(" ", array_slice($recommendations, 0, rand(2, 3)));
    }
}
