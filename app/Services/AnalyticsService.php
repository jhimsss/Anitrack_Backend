<?php
namespace App\Services;

use App\Models\Farm;
use App\Models\Harvest;
use App\Models\PlantingSeason;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    protected $connection = 'mysql_analytics';
    public function getDescriptiveAnalytics(int $farmerId = null): array
    {
        $query = Harvest::query()
            ->when($farmerId, function($q) use ($farmerId) {
                return $q->whereHas('farm', function($q) use ($farmerId) {
                    $q->where('farmer_id', $farmerId);
                });
            })
            ->join('planting_seasons', 'harvests.planting_season_id', '=', 'planting_seasons.id')
            ->select(
                DB::raw('YEAR(harvests.harvest_date) as year'),
                DB::raw('AVG(harvests.yield_per_hectare) as avg_yield'),
                DB::raw('AVG(planting_seasons.fertilizer_used) as avg_fertilizer'),
                DB::raw('AVG(planting_seasons.pesticide_used) as avg_pesticide'),
                DB::raw('COUNT(*) as harvest_count')
            )
            ->groupBy('year')
            ->orderBy('year');

        $data = $query->get();

        return [
            'yearly_trends' => $data,
            'total_harvests' => $data->sum('harvest_count'),
            'avg_yield' => $data->avg('avg_yield'),
            'avg_fertilizer' => $data->avg('avg_fertilizer'),
            'avg_pesticide' => $data->avg('avg_pesticide'),
            'yield_vs_fertilizer' => $this->getYieldVsFertilizerCorrelation($farmerId),
        ];
    }

    public function getDiagnosticAnalytics(int $farmerId = null): array
    {
        $anomalies = $this->detectAnomalies($farmerId);
        $yieldFactors = $this->analyzeYieldFactors($farmerId);

        return [
            'anomalies' => $anomalies,
            'yield_factors' => $yieldFactors,
            'recommendations' => $this->generateRecommendations($anomalies, $yieldFactors)
        ];
    }

    public function getPredictiveAnalytics(int $farmerId = null): array
    {
        $historicalData = Harvest::query()
            ->when($farmerId, function($q) use ($farmerId) {
                return $q->whereHas('farm', function($q) use ($farmerId) {
                    $q->where('farmer_id', $farmerId);
                });
            })
            ->orderBy('harvest_date')
            ->get();

        if ($historicalData->isEmpty()) {
            return [];
        }

        $alpha = 0.4;
        $forecasts = [];
        $lastValue = $historicalData->first()->yield_per_hectare;
        
        foreach ($historicalData as $data) {
            $forecast = $lastValue;
            $forecasts[] = [
                'date' => $data->harvest_date,
                'actual' => $data->yield_per_hectare,
                'forecast' => $forecast
            ];
            $lastValue = $alpha * $data->yield_per_hectare + (1 - $alpha) * $lastValue;
        }

        $nextForecast = $alpha * $historicalData->last()->yield_per_hectare + (1 - $alpha) * $lastValue;
        
        return [
            'historical' => $forecasts,
            'next_period_forecast' => $nextForecast,
            'confidence_interval' => [
                'lower' => $nextForecast * 0.9, 
                'upper' => $nextForecast * 1.1  
            ]
        ];
    }

    private function detectAnomalies(int $farmerId = null): Collection
    {
        $query = Harvest::query()
            ->when($farmerId, function($q) use ($farmerId) {
                return $q->whereHas('farm', function($q) use ($farmerId) {
                    $q->where('farmer_id', $farmerId);
                });
            })
            ->select([
                'harvests.*',
                DB::raw('(yield_per_hectare - LAG(yield_per_hectare) OVER (ORDER BY harvest_date)) / NULLIF(LAG(yield_per_hectare) OVER (ORDER BY harvest_date), 0) * 100 as yield_change_percent')
            ])
            ->orderBy('harvest_date', 'desc');

        return DB::table(DB::raw("({$query->toSql()}) as subquery"))
            ->mergeBindings($query->getQuery())
            ->whereRaw('ABS(yield_change_percent) > 30') 
            ->limit(5)
            ->get();
    }

    private function analyzeYieldFactors(int $farmerId = null): array
    {
        $bestSeasonType = DB::table('harvests')
            ->when($farmerId, function($q) use ($farmerId) {
                return $q->join('farms', 'harvests.farm_id', '=', 'farms.id')
                    ->where('farms.farmer_id', $farmerId);
            })
            ->join('planting_seasons', 'harvests.planting_season_id', '=', 'planting_seasons.id')
            ->select(
                'planting_seasons.season_type',
                DB::raw('AVG(harvests.yield_per_hectare) as avg_yield')
            )
            ->groupBy('planting_seasons.season_type')
            ->orderBy('avg_yield', 'desc')
            ->value('season_type');

        $stats = DB::table('harvests')
            ->when($farmerId, function($q) use ($farmerId) {
                return $q->join('farms', 'harvests.farm_id', '=', 'farms.id')
                    ->where('farms.farmer_id', $farmerId);
            })
            ->join('planting_seasons', 'harvests.planting_season_id', '=', 'planting_seasons.id')
            ->select(
                DB::raw('AVG(planting_seasons.fertilizer_used) as avg_fertilizer'),
                DB::raw('AVG(planting_seasons.pesticide_used) as avg_pesticide'),
                DB::raw('AVG(harvests.yield_per_hectare) as avg_yield')
            )
            ->first();

        return $stats ? array_merge((array)$stats, ['best_performing_season' => $bestSeasonType]) : [];
    }

    private function getYieldVsFertilizerCorrelation(int $farmerId = null): array
    {
        return Harvest::query()
            ->when($farmerId, function($q) use ($farmerId) {
                return $q->whereHas('farm', function($q) use ($farmerId) {
                    $q->where('farmer_id', $farmerId);
                });
            })
            ->join('planting_seasons', 'harvests.planting_season_id', '=', 'planting_seasons.id')
            ->select(
                DB::raw('YEAR(harvests.harvest_date) as year'),
                DB::raw('AVG(harvests.yield_per_hectare) as avg_yield'),
                DB::raw('AVG(planting_seasons.fertilizer_used) as avg_fertilizer')
            )
            ->groupBy('year')
            ->orderBy('year')
            ->get()
            ->toArray();
    }

    private function generateRecommendations(Collection $anomalies, $yieldFactors): array
    {
        $recommendations = [];
        
        foreach ($anomalies as $anomaly) {
            if (isset($anomaly->yield_change_percent) && $anomaly->yield_change_percent < -30) {
                $date = is_string($anomaly->harvest_date) ? Carbon::parse($anomaly->harvest_date) : $anomaly->harvest_date;
                $recommendations[] = "Significant yield drop detected in " . $date->format('F Y') . 
                                   ". Consider reviewing farming practices and input usage.";
            } elseif (isset($anomaly->yield_change_percent) && $anomaly->yield_change_percent > 30) {
                $date = is_string($anomaly->harvest_date) ? Carbon::parse($anomaly->harvest_date) : $anomaly->harvest_date;
                $recommendations[] = "Significant yield increase detected in " . $date->format('F Y') . 
                                   ". Analyze what worked well to replicate success.";
            }
        }

        if ($yieldFactors) {
            if (isset($yieldFactors->avg_fertilizer) && $yieldFactors->avg_fertilizer < 50) {
                $recommendations[] = "Low fertilizer usage detected. Consider optimizing fertilizer application for better yields.";
            } elseif (isset($yieldFactors->avg_fertilizer) && $yieldFactors->avg_fertilizer > 200) {
                $recommendations[] = "High fertilizer usage detected. Consider optimizing to reduce costs and environmental impact.";
            }
            
            if (isset($yieldFactors->avg_pesticide) && $yieldFactors->avg_pesticide > 20) {
                $recommendations[] = "High pesticide usage detected. Consider integrated pest management strategies.";
            }
            
            if (isset($yieldFactors->best_performing_variety) && $yieldFactors->best_performing_variety) {
                $recommendations[] = "Best performing variety: " . $yieldFactors->best_performing_variety;
            }
        }

        return array_slice(array_unique($recommendations), 0, 5); 
    }
}
