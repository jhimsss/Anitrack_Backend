<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PlantingSeason;
use App\Models\Farm;
use App\Models\Harvest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class PlantingSeasonController extends Controller
{

    public function index(Request $request)
    {

        $user = $request->user();

        $query = PlantingSeason::with(['farm']);

        if ($user->role !== 'admin') {
            $query->whereHas('farm', function ($q) use ($user) {
                $q->where('farmer_id', $user->id);
            });
        }

        $planting_seasons = $query->get();

        if ($planting_seasons->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'No records found'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $planting_seasons
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        
        DB::beginTransaction();
        
        try {
            $validated = $request->validate([
                'farm_id' => ['required','integer','exists:farms,id'],
                'season_name' => ['required','string','max:255'],
                'planting_date' => ['required','date'],
                'expected_harvest_date' => ['required','date','after_or_equal:planting_date'],
                'actual_harvest_date' => ['nullable','date'],
                'season_type' => ['required', Rule::in(['wet','dry'])],
                'status' => ['required', Rule::in(['planned','planted','growing','harvested','cancelled'])],
                'seed_quantity' => ['required','numeric','min:0'],
                'fertilizer_used' => ['nullable','numeric','min:0'],
                'pesticide_used' => ['nullable','numeric','min:0'],
                'labor_cost' => ['nullable','numeric','min:0'],
                'other_costs' => ['nullable','numeric','min:0'],
            ]);

            if ($user->role !== 'admin') {
                $farm = Farm::lockForUpdate()->findOrFail($validated['farm_id']);
                if ($farm->farmer_id !== $user->id) {
                    DB::rollBack();
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Unauthorized to create season for this farm'
                    ], 403);
                }
            }

            $existingSeason = PlantingSeason::where('farm_id', $validated['farm_id'])
                ->where(function($query) use ($validated) {
                    $query->whereBetween('planting_date', [$validated['planting_date'], $validated['expected_harvest_date']])
                          ->orWhereBetween('expected_harvest_date', [$validated['planting_date'], $validated['expected_harvest_date']])
                          ->orWhere(function($q) use ($validated) {
                              $q->where('planting_date', '<=', $validated['planting_date'])
                                ->where('expected_harvest_date', '>=', $validated['expected_harvest_date']);
                          });
                })
                ->exists();

            if ($existingSeason) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => 'A planting season already exists for this farm during the specified date range.'
                ], 422);
            }

            $season = PlantingSeason::create($validated);
            
            Log::info('Planting season created', [
                'season_id' => $season->id,
                'farm_id' => $validated['farm_id'],
                'action' => 'create',
                'data' => $validated
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'data' => $season
            ], 201);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Planting season creation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create planting season. Please try again.'
            ], 500);
        }
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();
        $season = PlantingSeason::with('farm')->findOrFail($id);

        if ($user->role !== 'admin' && $season->farm->farmer_id !== $user->id) {
            return response()->json(['status'=>'error','message'=>'Unauthorized'], 403);
        }

        return response()->json(['status'=>'success','data'=>$season]);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();
        
        DB::beginTransaction();
        
        try {
            $season = PlantingSeason::with('farm')->lockForUpdate()->findOrFail($id);

            if ($user->role !== 'admin' && $season->farm->farmer_id !== $user->id) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthorized'
                ], 403);
            }

            $validated = $request->validate([
                'farm_id' => ['sometimes','integer','exists:farms,id'],
                'season_name' => ['sometimes','string','max:255'],
                'planting_date' => ['sometimes','date'],
                'expected_harvest_date' => ['sometimes','date'],
                'actual_harvest_date' => ['nullable','date'],
                'season_type' => ['sometimes', Rule::in(['wet','dry'])],
                'status' => ['sometimes', Rule::in(['planned','planted','growing','harvested','cancelled'])],
                'seed_quantity' => ['sometimes','numeric','min:0'],
                'fertilizer_used' => ['nullable','numeric','min:0'],
                'pesticide_used' => ['nullable','numeric','min:0'],
                'labor_cost' => ['nullable','numeric','min:0'],
                'other_costs' => ['nullable','numeric','min:0'],
            ]);

            if (isset($validated['farm_id']) && $user->role !== 'admin') {
                $newFarm = Farm::findOrFail($validated['farm_id']);
                if ($newFarm->farmer_id !== $user->id) {
                    DB::rollBack();
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Unauthorized farm change'
                    ], 403);
                }
            }

            if (isset($validated['planting_date']) || isset($validated['expected_harvest_date'])) {
                $plantingDate = $validated['planting_date'] ?? $season->planting_date;
                $harvestDate = $validated['expected_harvest_date'] ?? $season->expected_harvest_date;
                $farmId = $validated['farm_id'] ?? $season->farm_id;

                $conflictingSeason = PlantingSeason::where('id', '!=', $id)
                    ->where('farm_id', $farmId)
                    ->where(function($query) use ($plantingDate, $harvestDate) {
                        $query->whereBetween('planting_date', [$plantingDate, $harvestDate])
                              ->orWhereBetween('expected_harvest_date', [$plantingDate, $harvestDate])
                              ->orWhere(function($q) use ($plantingDate, $harvestDate) {
                                  $q->where('planting_date', '<=', $plantingDate)
                                    ->where('expected_harvest_date', '>=', $harvestDate);
                              });
                    })
                    ->exists();

                if ($conflictingSeason) {
                    DB::rollBack();
                    return response()->json([
                        'status' => 'error',
                        'message' => 'The updated date range conflicts with an existing planting season for this farm.'
                    ], 422);
                }
            }

            $oldData = $season->getOriginal();
            
            $season->update($validated);
            
            Log::info('Planting season updated', [
                'season_id' => $season->id,
                'farm_id' => $season->farm_id,
                'action' => 'update',
                'old_data' => $oldData,
                'new_data' => $validated
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'data' => $season
            ]);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Planting season update failed', [
                'season_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update planting season. Please try again.'
            ], 500);
        }
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        
        DB::beginTransaction();
        
        try {
            $season = PlantingSeason::with(['harvests'])->lockForUpdate()->findOrFail($id);

            if ($user->role !== 'admin' && $season->farm->farmer_id !== $user->id) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthorized'
                ], 403);
            }

            if ($season->harvests()->exists()) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cannot delete planting season with associated harvests. Please delete the harvests first.'
                ], 422);
            }

            $seasonData = $season->toArray();
            
            $season->delete();

            Log::info('Planting season deleted', [
                'season_id' => $id,
                'farm_id' => $seasonData['farm_id'],
                'action' => 'delete',
                'deleted_data' => $seasonData
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Planting season deleted successfully'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Planting season deletion failed', [
                'season_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete planting season. Please try again.'
            ], 500);
        }
    }
}
