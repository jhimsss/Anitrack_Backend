<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\PredictionService;
use App\Models\Farm;

class PredictionController extends Controller
{
    protected $predictionService;

    public function __construct(PredictionService $predictionService)
    {
        $this->predictionService = $predictionService;
    }

    public function predictYield(Request $request, $farmId)
    {
        $user = $request->user();
        $farm = Farm::findOrFail($farmId);

        if ($user->role !== 'admin' && $farm->farmer_id !== $user->id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        try {
            $result = $this->predictionService->predictYield($farmId);
            return response()->json(['status' => 'success', 'data' => $result]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        }
    }

    public function suggestPlantingTime(Request $request, $farmId)
    {
        $user = $request->user();
        $farm = Farm::findOrFail($farmId);

        if ($user->role !== 'admin' && $farm->farmer_id !== $user->id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        try {
            $recommendations = $this->predictionService->suggestPlantingTime($farmId);
            return response()->json([
                'status' => 'success',
                'farm_id' => $farmId,
                'recommendations' => $recommendations
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        }
    }
}
