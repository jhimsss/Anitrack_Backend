<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Farm;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FarmController extends Controller
{
    /**
     * Display a listing of the farms.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'admin') {
            $farms = Farm::with('farmer')->get();
        } else {
            $farms = Farm::with('farmer')
                ->where('farmer_id', $user->id)
                ->get();
        }

        if ($farms->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'No records found'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $farms
        ]);
    }

    /**
     * Store a newly created farm.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'farm_name' => 'required|string|max:255',
            'total_area' => 'required|numeric|min:0',
            'soil_type' => 'required|in:clay,loam,sandy,clay_loam,silty_loam',
            'rice_variety' => 'required|string|max:255',
            'water_source' => 'required|in:irrigation,rainfed,deep_well,river',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'boundary_coordinates' => 'nullable|json',
            'elevation' => 'nullable|numeric',
            'is_active' => 'sometimes|boolean',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();

        try {
            $validated['farmer_id'] = $user->role === 'admin' && $request->has('farmer_id')
                ? $request->farmer_id
                : $user->id;

            if (isset($validated['boundary_coordinates'])) {
                $validated['boundary_coordinates'] = json_decode($validated['boundary_coordinates'], true);
            }

            $farm = Farm::create($validated);

            Log::info('Farm created', [
                'farm_id' => $farm->id,
                'farmer_id' => $validated['farmer_id'],
                'action' => 'create',
                'data' => $validated
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'data' => $farm
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Farm creation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create farm. Please try again.'
            ], 500);
        }
    }

    /**
     * Show a specific farm.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        $farm = Farm::with('farmer')->findOrFail($id);

        if ($user->role !== 'admin' && $farm->farmer_id !== $user->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized access'
            ], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $farm
        ]);
    }

    /**
     * Update a farm.
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        
        DB::beginTransaction();
        
        try {
            $farm = Farm::lockForUpdate()->findOrFail($id);

            if ($user->role !== 'admin' && $farm->farmer_id !== $user->id) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthorized access'
                ], 403);
            }

            $validated = $request->validate([
                'farm_name' => 'sometimes|string|max:255',
                'total_area' => 'sometimes|numeric|min:0',
                'soil_type' => 'sometimes|in:clay,loam,sandy,clay_loam,silty_loam',
                'rice_variety' => 'sometimes|string|max:255',
                'water_source' => 'sometimes|in:irrigation,rainfed,deep_well,river',
                'latitude' => 'sometimes|numeric|between:-90,90',
                'longitude' => 'sometimes|numeric|between:-180,180',
                'boundary_coordinates' => 'nullable|json',
                'elevation' => 'nullable|numeric',
                'is_active' => 'sometimes|boolean',
                'notes' => 'nullable|string',
            ]);

            if (isset($validated['boundary_coordinates'])) {
                $validated['boundary_coordinates'] = json_decode($validated['boundary_coordinates'], true);
            }

            $oldData = $farm->getOriginal();
            
            $farm->update($validated);

            Log::info('Farm updated', [
                'farm_id' => $farm->id,
                'farmer_id' => $farm->farmer_id,
                'action' => 'update',
                'old_data' => $oldData,
                'new_data' => $validated
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'data' => $farm
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Farm update failed', [
                'farm_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update farm. Please try again.'
            ], 500);
        }
    }

    /**
     * Delete a farm.
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        
        DB::beginTransaction();
        
        try {
            $farm = Farm::with(['plantingSeasons'])->findOrFail($id);

            if ($user->role !== 'admin' && $farm->farmer_id !== $user->id) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthorized access'
                ], 403);
            }

            if ($farm->plantingSeasons()->exists()) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cannot delete farm with active planting seasons. Please delete the planting seasons first.'
                ], 422);
            }

            $farmData = $farm->toArray();
            
            $farm->delete();

            Log::info('Farm deleted', [
                'farm_id' => $id,
                'farmer_id' => $farmData['farmer_id'],
                'action' => 'delete',
                'deleted_data' => $farmData
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Farm deleted successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Farm deletion failed', [
                'farm_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete farm. Please try again.'
            ], 500);
        }
    }

    /**
     * Get farms within a boundary for map view (for admin dashboard)
     */
    public function getFarmsInBoundary(Request $request)
    {
        $request->validate([
            'north' => 'required|numeric|between:-90,90',
            'south' => 'required|numeric|between:-90,90',
            'east' => 'required|numeric|between:-180,180',
            'west' => 'required|numeric|between:-180,180',
        ]);

        $farms = Farm::whereBetween('latitude', [$request->south, $request->north])
            ->whereBetween('longitude', [$request->west, $request->east])
            ->get(['id', 'farm_name', 'latitude', 'longitude', 'total_area', 'is_active']);

        return response()->json([
            'status' => 'success',
            'data' => $farms
        ]);
    }
}
