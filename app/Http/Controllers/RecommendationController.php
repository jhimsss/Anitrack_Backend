<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Farm;
use App\Models\PlantingSeason;
use App\Models\RecommendationLog;
use App\Services\RecommendationService;
use Illuminate\Support\Facades\DB;

class RecommendationController extends Controller
{
    public function __construct(protected RecommendationService $service)
    {
    }

    /**
     * Initial recommendation when setting up a planting season.
     */
    public function initPlantingRecommendation(Request $request)
    {
        $data = $request->validate([
            'farm_id' => 'required|exists:farms,id',
            'variety' => 'required|string',
            'season_type' => 'required|in:wet,dry',
            'target_planting_date' => 'required|date',
        ]);

        $farm = Farm::findOrFail($data['farm_id']);

        $window = $this->service->recommendPlantingWindow($farm, $data['variety'], $data['season_type']);
        $varietyRec = $this->service->recommendVariety($farm, $data['season_type'], Carbon::parse($data['target_planting_date']));

        $summary = $this->service->summarizeSeasonRecommendation(
            new PlantingSeason([
                'farm_id' => $farm->id,
                'variety' => $data['variety'],
                'season_type' => $data['season_type'],
                'planting_date' => $data['target_planting_date'],
            ]),
            $window,
            $varietyRec
        );

        $resolvedSeasonId = PlantingSeason::where('farm_id', $farm->id)
            ->whereDate('target_planting_date', Carbon::parse($data['target_planting_date'])->toDateString())
            ->value('id');

        $log = DB::transaction(function () use ($resolvedSeasonId, $data, $window, $varietyRec, $summary) {
            return RecommendationLog::create([
                'planting_season_id' => $resolvedSeasonId, 
                'user_id' => Auth::id(),
                'type' => 'planting_time',
                'input_context' => json_encode($data),
                'output_recommendation' => json_encode([
                    'window' => $window,
                    'variety' => $varietyRec,
                    'summary' => $summary,
                ]),
            ]);
        });

        return response()->json([
            'window' => $window,
            'variety' => $varietyRec,
            'summary' => $summary,
            'log_id' => $log->id,
        ]);
    }

    /**
     * Phase-based recommendations for an existing planting season.
     */



}
