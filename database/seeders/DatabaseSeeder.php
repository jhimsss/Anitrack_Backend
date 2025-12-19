<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Farm;
use App\Models\PlantingSeason;
use App\Models\Harvest;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (!User::where('email', 'test@example.com')->exists()) {
            User::factory()->create([
                'first_name' => 'Test',
                'last_name' => 'User',
                'email' => 'test@example.com',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]);
        }

        $johnDoe = User::updateOrCreate(
            ['id' => 1],
            [
                'first_name' => 'John',
                'middle_name' => 'Michael',
                'last_name' => 'Doe',
                'email' => 'john.doe@example.com',
                'password' => bcrypt('password'),
                'role' => 'farmer',
                'phone' => '+639123456780',
                'barangay' => 'San Roque',
                'municipality' => 'San Pablo',
                'province' => 'Laguna',
                'birthdate' => '1980-07-15',
                'years_farming' => 15,
                'email_verified_at' => now(),
                'is_active' => true,
                'created_at' => now()->subYears(5),
                'updated_at' => now(),
            ]
        );

        $farm1 = Farm::updateOrCreate(
            ['id' => 1],
            [
                'farmer_id' => $johnDoe->id,
                'farm_name' => 'Doe Family Rice Farm',
                'total_area' => 5.5,
                'soil_type' => 'clay_loam',
                'rice_variety' => 'NSIC Rc 222',
                'water_source' => 'irrigation',
                'latitude' => 14.0833,
                'longitude' => 121.3333,
                'elevation' => 120.5,
                'is_active' => true,
                'created_at' => now()->subYears(2),
                'updated_at' => now(),
            ]
        );

        $farm2 = Farm::updateOrCreate(
            ['id' => 2],
            [
                'farmer_id' => $johnDoe->id,
                'farm_name' => 'Doe Upland Farm',
                'total_area' => 3.2,
                'soil_type' => 'loam',
                'rice_variety' => 'NSIC Rc 160',
                'water_source' => 'rainfed',
                'latitude' => 14.0900,
                'longitude' => 121.3400,
                'elevation' => 150.0,
                'is_active' => true,
                'created_at' => now()->subYear(),
                'updated_at' => now(),
            ]
        );

        $season1 = PlantingSeason::updateOrCreate(
            ['id' => 1],
            [
                'farm_id' => $farm1->id,
                'season_name' => 'Wet Season 2024',
                'planting_date' => '2024-06-15',
                'expected_harvest_date' => '2024-11-20',
                'actual_harvest_date' => null,
                'season_type' => 'wet',
                'status' => 'growing',
                'seed_quantity' => 50.5,
                'fertilizer_used' => 200.0,
                'pesticide_used' => 5.0,
                'labor_cost' => 15000.00,
                'other_costs' => 5000.00,
                'created_at' => '2024-06-10 00:00:00',
                'updated_at' => now(),
            ]
        );

        $season2 = PlantingSeason::updateOrCreate(
            ['id' => 2],
            [
                'farm_id' => $farm1->id,
                'season_name' => 'Dry Season 2024',
                'planting_date' => '2024-01-10',
                'expected_harvest_date' => '2024-05-15',
                'actual_harvest_date' => '2024-05-10',
                'season_type' => 'dry',
                'status' => 'harvested',
                'seed_quantity' => 45.0,
                'fertilizer_used' => 180.0,
                'pesticide_used' => 4.5,
                'labor_cost' => 14000.00,
                'other_costs' => 4500.00,
                'created_at' => '2024-01-05 00:00:00',
                'updated_at' => '2024-05-10 00:00:00',
            ]
        );

        $harvest1 = Harvest::updateOrCreate(
            ['id' => 1],
            [
                'planting_season_id' => $season2->id,
                'farm_id' => $farm1->id,
                'harvest_date' => '2024-05-10',
                'yield_kg' => 2750.50,
                'yield_per_hectare' => 500.09,
                'moisture_content' => 14.5,
                'quality_grade' => 'grade_1',
                'market_price' => 18.50,
                'notes' => 'Good yield despite some pest issues in the early season.',
                'created_at' => '2024-05-10 00:00:00',
                'updated_at' => '2024-05-10 00:00:00',
            ]
        );

        $season3 = PlantingSeason::updateOrCreate(
            ['id' => 3],
            [
                'farm_id' => $farm2->id,
                'season_name' => 'Wet Season 2024',
                'planting_date' => '2024-06-01',
                'expected_harvest_date' => '2024-11-15',
                'actual_harvest_date' => null,
                'season_type' => 'wet',
                'status' => 'growing',
                'seed_quantity' => 25.0,
                'fertilizer_used' => 90.0,
                'pesticide_used' => 2.0,
                'labor_cost' => 8000.00,
                'other_costs' => 2500.00,
                'created_at' => '2024-05-25 00:00:00',
                'updated_at' => now(),
            ]
        );

        $this->command->info('Successfully seeded initial John Doe data');
        
        $this->seedJohnDoesAdditionalFarms($johnDoe);
        
        $this->seedAdditionalFarmers(10);
    }
    
    /**
     * Seed additional farmers with their farms, planting seasons, and harvests
     */
    /**
     * Seed additional farms, planting seasons, and harvests for John Doe
     */
    private function seedJohnDoesAdditionalFarms(User $johnDoe): void
    {
        $faker = \Faker\Factory::create();
        $farmCounter = 3; 
        $seasonCounter = 4; 
        $harvestCounter = 2; 
        
        for ($i = 0; $i < 8; $i++) {
            $farm = Farm::create([
                'id' => $farmCounter,
                'farmer_id' => $johnDoe->id,
                'farm_name' => $faker->randomElement([
                    'Doe Family', 'John Michael', 'Doe & Sons', 'Doe Heritage', 
                    'Doe Legacy', 'Doe Premium', 'Doe Golden', 'Doe Harvest'
                ]) . ' ' . $faker->randomElement([
                    'Rice Fields', 'Agricultural Land', 'Farm', 'Plantation'
                ]),
                'total_area' => $faker->randomFloat(2, 2, 15),
                'soil_type' => $faker->randomElement(['clay', 'loam', 'sandy', 'clay_loam', 'silty_loam']),
                'rice_variety' => 'NSIC Rc ' . $faker->numberBetween(100, 300),
                'water_source' => $faker->randomElement(['irrigation', 'rainfed', 'deep_well', 'river']),
                'latitude' => 14.0833 + ($faker->randomFloat(4, -0.1, 0.1)),
                'longitude' => 121.3333 + ($faker->randomFloat(4, -0.1, 0.1)),
                'elevation' => $faker->numberBetween(50, 200),
                'is_active' => $faker->boolean(90),
                'created_at' => now()->subYears($faker->numberBetween(1, 5)),
                'updated_at' => now(),
            ]);
            
            $this->command->info("Created farm #{$farm->id}: {$farm->farm_name}");
            
            $seasonCount = $faker->numberBetween(3, 6); 
            
            for ($j = 0; $j < $seasonCount; $j++) {
                $plantingDate = $faker->dateTimeBetween(
                    $farm->created_at,
                    $j === $seasonCount - 1 ? 'now' : '-1 month'
                );
                
                $seasonType = (int)$plantingDate->format('m') >= 6 ? 'wet' : 'dry';
                $expectedHarvestDate = (clone $plantingDate)->modify('+5 months');
                $isHarvested = $expectedHarvestDate < new \DateTime();
                $actualHarvestDate = $isHarvested ? 
                    $faker->dateTimeBetween($plantingDate, $expectedHarvestDate) : 
                    null;
                
                $season = PlantingSeason::create([
                    'id' => $seasonCounter,
                    'farm_id' => $farm->id,
                    'season_name' => ucfirst($seasonType) . ' Season ' . $plantingDate->format('Y'),
                    'planting_date' => $plantingDate,
                    'expected_harvest_date' => $expectedHarvestDate,
                    'actual_harvest_date' => $actualHarvestDate,
                    'season_type' => $seasonType,
                    'status' => $isHarvested ? 'harvested' : $faker->randomElement(['planned', 'planted', 'growing']),
                    'seed_quantity' => $faker->randomFloat(2, 20, 100),
                    'fertilizer_used' => $faker->randomFloat(2, 50, 300),
                    'pesticide_used' => $faker->randomFloat(2, 2, 15),
                    'labor_cost' => $faker->randomFloat(2, 5000, 30000),
                    'other_costs' => $faker->randomFloat(2, 1000, 10000),
                    'created_at' => $plantingDate,
                    'updated_at' => $actualHarvestDate ?? now(),
                ]);
                
                $this->command->info("  - Created season #{$season->id}: {$season->season_name}");
                
                if ($isHarvested) {
                    $harvestCount = $faker->numberBetween(1, 3); 
                    
                    for ($k = 0; $k < $harvestCount; $k++) {
                        $harvestDate = $k === 0 ? 
                            $actualHarvestDate : 
                            $faker->dateTimeBetween($actualHarvestDate, $expectedHarvestDate);
                        
                        $yieldKg = $faker->randomFloat(2, 500, 5000);
                        $yieldPerHectare = $yieldKg / $farm->total_area;
                        
                        Harvest::create([
                            'id' => $harvestCounter,
                            'planting_season_id' => $season->id,
                            'farm_id' => $farm->id,
                            'harvest_date' => $harvestDate,
                            'yield_kg' => $yieldKg,
                            'yield_per_hectare' => $yieldPerHectare,
                            'moisture_content' => $faker->randomFloat(2, 10, 20),
                            'quality_grade' => $faker->randomElement(['premium', 'grade_1', 'grade_2', 'rejected']),
                            'market_price' => $faker->randomFloat(2, 15, 30),
                            'notes' => $faker->optional(0.6)->sentence(),
                            'created_at' => $harvestDate,
                            'updated_at' => $harvestDate,
                        ]);
                        
                        $this->command->info("    - Created harvest #{$harvestCounter}: {$yieldKg} kg");
                        $harvestCounter++;
                    }
                }
                
                $seasonCounter++;
            }
            
            $farmCounter++;
        }
        
        $existingFarms = Farm::where('farmer_id', $johnDoe->id)->get();
        
        while ($harvestCounter < 90) {
            $farm = $faker->randomElement($existingFarms);
            
            $plantingDate = $faker->dateTimeBetween(
                $farm->created_at,
                'now'
            );
            
            $seasonType = (int)$plantingDate->format('m') >= 6 ? 'wet' : 'dry';
            $expectedHarvestDate = (clone $plantingDate)->modify('+5 months');
            $isHarvested = $expectedHarvestDate < new \DateTime();
            
            if (!$isHarvested) continue; 
            
            $actualHarvestDate = $faker->dateTimeBetween($plantingDate, $expectedHarvestDate);
            
            $season = PlantingSeason::create([
                'id' => $seasonCounter,
                'farm_id' => $farm->id,
                'season_name' => ucfirst($seasonType) . ' Season ' . $plantingDate->format('Y') . ' ' . $faker->randomLetter() . $faker->randomLetter(),
                'planting_date' => $plantingDate,
                'expected_harvest_date' => $expectedHarvestDate,
                'actual_harvest_date' => $actualHarvestDate,
                'season_type' => $seasonType,
                'status' => 'harvested',
                'seed_quantity' => $faker->randomFloat(2, 20, 100),
                'fertilizer_used' => $faker->randomFloat(2, 50, 300),
                'pesticide_used' => $faker->randomFloat(2, 2, 15),
                'labor_cost' => $faker->randomFloat(2, 5000, 30000),
                'other_costs' => $faker->randomFloat(2, 1000, 10000),
                'created_at' => $plantingDate,
                'updated_at' => $actualHarvestDate,
            ]);
            
            $harvestsThisSeason = $faker->numberBetween(1, 3);
            
            for ($k = 0; $k < $harvestsThisSeason; $k++) {
                $harvestDate = $k === 0 ? 
                    $actualHarvestDate : 
                    $faker->dateTimeBetween($actualHarvestDate, $expectedHarvestDate);
                
                $yieldKg = $faker->randomFloat(2, 500, 5000);
                $yieldPerHectare = $yieldKg / $farm->total_area;
                
                Harvest::create([
                    'id' => $harvestCounter,
                    'planting_season_id' => $season->id,
                    'farm_id' => $farm->id,
                    'harvest_date' => $harvestDate,
                    'yield_kg' => $yieldKg,
                    'yield_per_hectare' => $yieldPerHectare,
                    'moisture_content' => $faker->randomFloat(2, 10, 20),
                    'quality_grade' => $faker->randomElement(['premium', 'grade_1', 'grade_2', 'rejected']),
                    'market_price' => $faker->randomFloat(2, 15, 30),
                    'notes' => $faker->optional(0.6)->sentence(),
                    'created_at' => $harvestDate,
                    'updated_at' => $harvestDate,
                ]);
                
                $this->command->info("  - Created additional harvest #{$harvestCounter}: {$yieldKg} kg");
                $harvestCounter++;
                
                if ($harvestCounter >= 90) break 2; 
            }
            
            $seasonCounter++;
        }
        
        $this->command->info("Successfully created a total of {$harvestCounter} harvest records for John Michael Doe");
    }
    
    /**
     * Seed additional farmers with their data
     */
    private function seedAdditionalFarmers(int $count): void
    {
        $faker = \Faker\Factory::create();
        
        for ($i = 0; $i < $count; $i++) {
            $farmer = User::create([
                'first_name' => $faker->firstName(),
                'middle_name' => $faker->optional(0.7)->lastName(), 
                'last_name' => $faker->lastName(),
                'email' => $faker->unique()->safeEmail(),
                'password' => bcrypt('password'),
                'role' => 'farmer',
                'phone' => '+63' . $faker->numberBetween(9000000000, 9999999999),
                'barangay' => $faker->citySuffix() . ' ' . $faker->city(),
                'municipality' => $faker->city(),
                'province' => $faker->state(),
                'birthdate' => $faker->dateTimeBetween('-60 years', '-20 years')->format('Y-m-d'),
                'years_farming' => $faker->numberBetween(1, 40),
                'is_active' => $faker->boolean(90), 
                'email_verified_at' => now(),
                'created_at' => $faker->dateTimeBetween('-5 years', 'now'),
                'updated_at' => now(),
            ]);
            
            $farmCount = $faker->numberBetween(1, 3);
            for ($j = 0; $j < $farmCount; $j++) {
                $farm = Farm::create([
                    'farmer_id' => $farmer->id,
                    'farm_name' => $faker->company() . ' ' . $faker->randomElement(['Farm', 'Rice Fields', 'Plantation', 'Agricultural Land']),
                    'total_area' => $faker->randomFloat(2, 1, 20),
                    'soil_type' => $faker->randomElement(['clay', 'loam', 'sandy', 'clay_loam', 'silty_loam']),
                    'rice_variety' => 'NSIC Rc ' . $faker->numberBetween(100, 300),
                    'water_source' => $faker->randomElement(['irrigation', 'rainfed', 'deep_well', 'river']),
                    'latitude' => $faker->latitude(5, 19),
                    'longitude' => $faker->longitude(116, 127),
                    'elevation' => $faker->numberBetween(0, 500),
                    'is_active' => $faker->boolean(85), 
                    'created_at' => $faker->dateTimeBetween('-5 years', 'now'),
                    'updated_at' => now(),
                ]);
                
                $seasonCount = $faker->numberBetween(2, 4);
                for ($k = 0; $k < $seasonCount; $k++) {
                    $plantingDate = $faker->dateTimeBetween('-2 years', '+6 months');
                    $expectedHarvestDate = (clone $plantingDate)->modify('+5 months');
                    $isHarvested = $faker->boolean(80); 
                    $actualHarvestDate = $isHarvested ? 
                        $faker->dateTimeBetween($plantingDate, $expectedHarvestDate) : 
                        null;
                    
                    $season = PlantingSeason::create([
                        'farm_id' => $farm->id,
                        'season_name' => $faker->randomElement(['Wet', 'Dry']) . ' Season ' . $plantingDate->format('Y'),
                        'planting_date' => $plantingDate,
                        'expected_harvest_date' => $expectedHarvestDate,
                        'actual_harvest_date' => $actualHarvestDate,
                        'season_type' => $plantingDate->format('m') >= 6 ? 'wet' : 'dry',
                        'status' => $isHarvested ? 'harvested' : $faker->randomElement(['planned', 'planted', 'growing']),
                        'seed_quantity' => $faker->randomFloat(2, 10, 100),
                        'fertilizer_used' => $faker->optional(0.9)->randomFloat(2, 10, 500), 
                        'pesticide_used' => $faker->optional(0.7)->randomFloat(2, 0.5, 20), 
                        'labor_cost' => $faker->randomFloat(2, 5000, 50000),
                        'other_costs' => $faker->randomFloat(2, 1000, 20000),
                        'created_at' => $plantingDate,
                        'updated_at' => $actualHarvestDate ?? now(),
                    ]);
                    
                    if ($isHarvested) {
                        $yieldKg = $faker->randomFloat(2, 1000, 10000);
                        $yieldPerHectare = $yieldKg / $farm->total_area;
                        
                        Harvest::create([
                            'planting_season_id' => $season->id,
                            'farm_id' => $farm->id,
                            'harvest_date' => $actualHarvestDate,
                            'yield_kg' => $yieldKg,
                            'yield_per_hectare' => $yieldPerHectare,
                            'moisture_content' => $faker->randomFloat(2, 10, 20),
                            'quality_grade' => $faker->randomElement(['premium', 'grade_1', 'grade_2', 'rejected']),
                            'market_price' => $faker->randomFloat(2, 10, 30),
                            'notes' => $faker->optional(0.7)->sentence(), 
                            'created_at' => $actualHarvestDate,
                            'updated_at' => $actualHarvestDate,
                        ]);
                    }
                }
            }
            
            $this->command->info("Seeded farmer: {$farmer->first_name} {$farmer->last_name} with {$farmCount} farms");
        }
        
        $this->command->info('Successfully seeded ' . $count . ' additional farmers with their data!');
    }
}
