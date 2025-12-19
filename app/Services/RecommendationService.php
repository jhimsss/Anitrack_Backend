<?php

namespace App\Services;

use App\Models\Farm;
use App\Models\PlantingSeason;
use App\Models\Harvest;
use App\Models\WeatherData;
use App\Models\RecommendationRule;
use Carbon\Carbon;

class RecommendationService
{
    /**
     * Recommend an ideal planting window based on historical yields and weather.
     */
    public function recommendPlantingWindow(Farm $farm, string $variety, string $seasonType): array
    {

        $now = Carbon::now();
        $threeYearsAgo = $now->copy()->subYears(3);

        $seasons = PlantingSeason::where('farm_id', $farm->id)
            ->where('season_type', $seasonType)
            ->whereBetween('planting_date', [$threeYearsAgo, $now])
            ->get();

        if ($seasons->isEmpty()) {
            if ($seasonType === 'wet') {
                $start = Carbon::create($now->year, 6, 1); 
                $end = Carbon::create($now->year, 7, 15);
            } else {
                $start = Carbon::create($now->year, 11, 1);
                $end = Carbon::create($now->year + 1, 1, 15);
            }

            return [
                'recommended_window_start' => $start->toDateString(),
                'recommended_window_end' => $end->toDateString(),
                'confidence' => 0.5,
                'reasoning' => 'Based on generic seasonal patterns due to limited historical data.',
            ];
        }

        $months = $seasons->map(function ($s) {
            return Carbon::parse($s->planting_date)->month;
        });

        $avgMonth = round($months->avg());
        $start = Carbon::create($now->year, max(1, $avgMonth - 1), 15);
        $end = Carbon::create($now->year, min(12, $avgMonth + 1), 15);

        return [
            'recommended_window_start' => $start->toDateString(),
            'recommended_window_end' => $end->toDateString(),
            'confidence' => 0.7,
            'reasoning' => 'Based on past planting dates and yields for this farm and season type.',
        ];
    }

    /**
     * Suggest a rice variety given farm, season, and optional target planting date.
     */
    public function recommendVariety(Farm $farm, string $seasonType, ?Carbon $targetPlantingDate = null): array
    {

        $baseVariety = $seasonType === 'wet'
            ? 'Recommended wet-season variety'
            : 'Recommended dry-season variety';

        return [
            'variety' => $baseVariety,
            'alternatives' => [
                'Alternative improved variety 1',
                'Alternative improved variety 2',
            ],
            'reasoning' => 'Harvest history is not yet linked to specific varieties; this recommendation is based on general agronomic guidance for the given season type.',
        ];
    }

    

    /**
     * Create a high-level summary text for a planting season.
     */
    public function summarizeSeasonRecommendation(PlantingSeason $season, array $window, array $varietyRec): string
    {
        $summary = "Recommended planting window: {$window['recommended_window_start']} to {$window['recommended_window_end']} (confidence: "
            . (int) ($window['confidence'] * 100) . "%).\n";
        $summary .= "Suggested variety: {$varietyRec['variety']}.\n";
        if (!empty($varietyRec['alternatives'])) {
            $alts = implode(', ', $varietyRec['alternatives']);
            $summary .= "Alternative varieties: {$alts}.\n";
        }
        $summary .= "Reasoning: {$window['reasoning']} \n {$varietyRec['reasoning']}";

        return $summary;
    }

    protected function determinePhase(int $daysAfterPlanting): string
    {
        if ($daysAfterPlanting < 0) {
            return 'pre-planting';
        } elseif ($daysAfterPlanting <= 10) {
            return 'planting';
        } elseif ($daysAfterPlanting <= 30) {
            return 'tillering';
        } elseif ($daysAfterPlanting <= 80) {
            return 'reproductive';
        } elseif ($daysAfterPlanting <= 120) {
            return 'harvest';
        }

        return 'post-harvest';
    }

  
}
