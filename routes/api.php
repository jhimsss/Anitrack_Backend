<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FarmController;
use App\Http\Controllers\HarvestController;
use App\Http\Controllers\PredictionController;
use App\Http\Controllers\PlantingSeasonController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\RecommendationController;
use Illuminate\Http\Request;
use App\Services\RecommendationService;
use App\Models\Farm;
use App\Models\PlantingSeason;
use App\Http\Controllers\LoginHistoryController;
use App\Http\Controllers\AuditLogController;
use App\Models\User;


Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);


Route::middleware(['auth:sanctum'])->group(function () {   


    Route::get('login-history', [LoginHistoryController::class, 'index']);

    Route::get('/audit-logs', [AuditLogController::class, 'index']);
    Route::get('/audit-logs/{id}', [AuditLogController::class, 'show']);

    Route::get('/user', [AuthController::class, 'user']);
    Route::put('/user', [AuthController::class, 'updateProfile']);
    Route::post('/user/profile-picture', [AuthController::class, 'uploadProfilePicture']);
    Route::post('/logout', [AuthController::class, 'logout']);

   
    Route::get('planting_seasons', [PlantingSeasonController::class, 'index']);
    Route::post('planting_seasons', [PlantingSeasonController::class, 'store']);
    Route::get('planting_seasons/{id}', [PlantingSeasonController::class, 'show']);
    Route::put('planting_seasons/{id}', [PlantingSeasonController::class, 'update']);
    Route::delete('planting_seasons/{id}', [PlantingSeasonController::class, 'destroy']);


    Route::prefix('farms')->group(function () {
        Route::get('/', [FarmController::class, 'index']);
        Route::post('/', [FarmController::class, 'store']);
        Route::get('/{id}', [FarmController::class, 'show']);
        Route::put('/{id}', [FarmController::class, 'update']);
        Route::delete('/{id}', [FarmController::class, 'destroy']);

        Route::apiResource('planting-seasons', PlantingSeasonController::class);
    });

    


    Route::prefix('harvests')->group(function () {
        Route::get('/', [HarvestController::class, 'index']);
        Route::post('/', [HarvestController::class, 'store']);
        Route::get('/{id}/prediction', [HarvestController::class, 'getYieldPrediction']);
        Route::put('/{id}', [HarvestController::class, 'update']);
        Route::delete('/{id}', [HarvestController::class, 'destroy']);
    });

   Route::prefix('predictions')->group(function () {
        Route::get('/{farmId}/yield', [PredictionController::class, 'predictYield']);
        Route::get('/{farmId}/recommendation', [PredictionController::class, 'suggestPlantingTime']);
    });


    Route::prefix('analytics')->group(function () {
        Route::get('/dashboard', [AnalyticsController::class, 'getAnalyticsDashboard']);
        Route::get('/descriptive', [AnalyticsController::class, 'getDescriptiveAnalytics']);
        Route::get('/diagnostic', [AnalyticsController::class, 'getDiagnosticAnalytics']);
        Route::get('/predictive', [AnalyticsController::class, 'getPredictiveAnalytics']);
        Route::get('/prescriptive', [AnalyticsController::class, 'getPrescriptiveAnalytics']);
    });


    Route::prefix('recommendations')->group(function () {
        Route::post('/init-planting', [RecommendationController::class, 'initPlantingRecommendation']);
        Route::get('/init-planting', function (Request $request, RecommendationService $service) {
            $data = $request->validate([
                'farm_id' => 'required|exists:farms,id',
                'variety' => 'required|string',
                'season_type' => 'required|in:wet,dry',
                'target_planting_date' => 'required|date',
            ]);

            $farm = Farm::findOrFail($data['farm_id']);

            $window = $service->recommendPlantingWindow($farm, $data['variety'], $data['season_type']);
            $season = new PlantingSeason([
                'farm_id' => $farm->id,
                'variety' => $data['variety'],
                'season_type' => $data['season_type'],
                'planting_date' => $data['target_planting_date'],
            ]);

        });

       
    });

    
});
