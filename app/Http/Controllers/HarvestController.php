<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Harvest;
use App\Models\PlantingSeason;
use App\Services\PredictionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class HarvestController extends Controller
{
    protected $predictionService;

    public function __construct(PredictionService $predictionService)
    {
        $this->predictionService = $predictionService;
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $query = Harvest::with(['plantingSeason', 'farm']);

        if ($user->role !== 'admin') {
            $query->whereHas('farm', function ($q) use ($user) {
                $q->where('farmer_id', $user->id);
            });
        }

        $harvests = $query->get();

        if ($harvests->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'No records found'
            ], 404);
        }

        DB::commit();
        
        return response()->json([
            'status' => 'success',
            'data' => $harvests
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'planting_season_id' => 'required|exists:planting_seasons,id',
            'harvest_date' => 'required|date',
            'yield_kg' => 'required|numeric|min:0',
            'moisture_content' => 'nullable|numeric|between:0,100',
            'quality_grade' => 'required|in:premium,grade_1,grade_2,rejected',
            'market_price' => 'nullable|numeric|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        
        try {
            $plantingSeason = PlantingSeason::lockForUpdate()->findOrFail($request->planting_season_id);

            if ($user->role !== 'admin' && $plantingSeason->farm->farmer_id !== $user->id) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
            }

            $harvestData = $request->all();
            $harvestData['farm_id'] = $plantingSeason->farm_id;
            $harvest = Harvest::create($harvestData);

            $plantingSeason->update([
                'status' => 'harvested',
                'actual_harvest_date' => $request->harvest_date
            ]);

            Log::info('Harvest recorded', [
                'harvest_id' => $harvest->id,
                'planting_season_id' => $plantingSeason->id,
                'action' => 'create',
                'data' => $harvestData
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'data' => $harvest->load(['plantingSeason', 'farm'])
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to store harvest', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'status' => 'error', 
                'message' => 'Failed to store harvest: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();
        
        $validator = Validator::make($request->all(), [
            'harvest_date' => 'sometimes|required|date',
            'yield_kg' => 'sometimes|required|numeric|min:0',
            'moisture_content' => 'nullable|numeric|between:0,100',
            'quality_grade' => 'sometimes|required|in:premium,grade_1,grade_2,rejected',
            'market_price' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        
        try {
            $harvest = Harvest::with(['plantingSeason', 'farm'])
                ->lockForUpdate()
                ->find($id);
            
            if (!$harvest) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => 'Harvest record not found'
                ], 404);
            }

            if ($user->role !== 'admin' && $harvest->farm->farmer_id !== $user->id) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthorized to update this harvest'
                ], 403);
            }

            $oldData = $harvest->toArray();
            $harvest->update($request->all());

            if ($request->has('harvest_date') && $harvest->plantingSeason) {
                $harvest->plantingSeason->update([
                    'actual_harvest_date' => $request->harvest_date
                ]);
            }

            Log::info('Harvest updated', [
                'harvest_id' => $harvest->id,
                'action' => 'update',
                'old_data' => $oldData,
                'new_data' => $harvest->toArray(),
                'changes' => $harvest->getChanges()
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Harvest updated successfully',
                'data' => $harvest->load(['plantingSeason', 'farm'])
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update harvest', [
                'error' => $e->getMessage(),
                'harvest_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'status' => 'error', 
                'message' => 'Failed to update harvest: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        
        DB::beginTransaction();
        
        try {
            $harvest = Harvest::with(['plantingSeason', 'farm'])
                ->lockForUpdate()
                ->find($id);
            
            if (!$harvest) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => 'Harvest record not found'
                ], 404);
            }

            if ($user->role !== 'admin' && $harvest->farm->farmer_id !== $user->id) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthorized to delete this harvest'
                ], 403);
            }

            $harvestData = $harvest->toArray();
            $harvest->delete();

            if ($harvest->plantingSeason) {
                $hasOtherHarvests = Harvest::where('planting_season_id', $harvest->planting_season_id)
                    ->where('id', '!=', $harvest->id)
                    ->exists();

                if (!$hasOtherHarvests) {
                    $harvest->plantingSeason->update([
                        'status' => 'growing',
                        'actual_harvest_date' => null
                    ]);
                }
            }

            Log::info('Harvest deleted', [
                'harvest_id' => $id,
                'action' => 'delete',
                'data' => $harvestData
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Harvest deleted successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete harvest', [
                'error' => $e->getMessage(),
                'harvest_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'status' => 'error', 
                'message' => 'Failed to delete harvest: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getYieldPrediction(Request $request, $farmId)
    {
        $user = $request->user();
        $farm = \App\Models\Farm::findOrFail($farmId);

        if ($user->role !== 'admin' && $farm->farmer_id !== $user->id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        try {
            $prediction = $this->predictionService->predictYield($farmId, 'exponential_smoothing');
            return response()->json(['status' => 'success', 'prediction' => $prediction]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Prediction failed'], 500);
        }
    }
}
