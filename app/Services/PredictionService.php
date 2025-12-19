<?php

namespace App\Services;

use App\Models\Harvest;
use App\Models\Farm;
use App\Models\PredictiveModel;
use Illuminate\Support\Facades\DB;

class PredictionService
{
 public function predictYield($farmId, $method = 'exponential_smoothing')
{
    $farm = Farm::findOrFail($farmId);
    $historicalData = Harvest::where('farm_id', $farmId)
        ->orderBy('harvest_date', 'asc')
        ->get();

    if ($historicalData->count() < 3) {
        throw new \Exception('Insufficient historical data for prediction');
    }

    switch ($method) {
        case 'moving_average':
            $result = $this->threePointMovingAverage($historicalData);
            break;
        default:
            $result = $this->exponentialSmoothing($historicalData);
            break;
    }

    DB::transaction(function () use ($farmId, $method, $result, $historicalData) {
        PredictiveModel::create([
            'farm_id' => $farmId,
            'model_type' => $method,
            'parameters' => [
                'sample_size' => $historicalData->count(),
            ],
            'predicted_yield' => $result['predicted_yield'],
            'confidence_interval' => $result['confidence'],
            'prediction_date' => now(),
            'target_date' => now()->addMonths(3), 
            'notes' => 'Automatically generated prediction.',
        ]);
    });

    return $result;
}


    private function exponentialSmoothing($data)
    {
        $alpha = 0.4; 
        $yields = $data->pluck('yield_per_hectare')->toArray();
        
        $smoothed = [$yields[0]]; 
        
        for ($i = 1; $i < count($yields); $i++) {
            $smoothed[] = $alpha * $yields[$i] + (1 - $alpha) * $smoothed[$i - 1];
        }
        
        $nextPrediction = $alpha * end($yields) + (1 - $alpha) * end($smoothed);
        
        return [
            'predicted_yield' => round($nextPrediction, 2),
            'confidence' => 0.85,
            'method' => 'exponential_smoothing'
        ];
    }

    private function threePointMovingAverage($data)
    {
        $yields = $data->pluck('yield_per_hectare')->toArray();
        $lastThree = array_slice($yields, -3);
        $average = array_sum($lastThree) / count($lastThree);
        
        return [
            'predicted_yield' => round($average, 2),
            'confidence' => 0.80,
            'method' => '3_point_moving_average'
        ];
    }

    public function suggestPlantingTime($farmId)
    {
        $farm = Farm::findOrFail($farmId);
        
        $municipality = $farm->farmer->municipality;
        $soilType = $farm->soil_type;
        $waterSource = $farm->water_source;
        
        $recommendations = $this->getPlantingRecommendations($municipality, $soilType, $waterSource);
        
        return $recommendations;
    }

    private function getPlantingRecommendations($municipality, $soilType, $waterSource)
    {
        $recommendations = [];
        
        if ($waterSource === 'rainfed') {
            $recommendations[] = [
                'season' => 'Wet Season',
                'recommended_dates' => 'June - July',
                'reason' => 'Optimal rainfall for rainfed farms'
            ];
        }
        
        if ($waterSource === 'irrigation') {
            $recommendations[] = [
                'season' => 'Dry Season',
                'recommended_dates' => 'January - February',
                'reason' => 'Irrigation available, less pest pressure'
            ];
        }
        
        if ($soilType === 'clay') {
            $recommendations[] = [
                'note' => 'Clay soil retains water well - good for water conservation'
            ];
        }
        
        return $recommendations;
    }
}
