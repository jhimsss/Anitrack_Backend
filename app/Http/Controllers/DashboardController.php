<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardAggregatorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    protected $dashboardService;

    public function __construct(DashboardAggregatorService $dashboardService)
    {
        $this->middleware('auth:sanctum');
        $this->dashboardService = $dashboardService;
    }

    /**
     * Get dashboard statistics
     */
    public function index(Request $request)
    {
        $forceRefresh = $request->boolean('refresh', false);
        $userId = $request->user()->id;
        
        if ($request->user()->isAdmin() && $request->has('user_id')) {
            $userId = $request->input('user_id');
        }

        $stats = $this->dashboardService->getDashboardStats($userId, $forceRefresh);
        
        return response()->json([
            'status' => 'success',
            'data' => $stats
        ]);
    }

    /**
     * Force refresh of dashboard cache
     */
    public function refresh(Request $request)
    {
        $userId = $request->user()->id;
        
        if ($request->user()->isAdmin() && $request->boolean('all', false)) {
            $this->dashboardService->preAggregateDashboardData();
            return response()->json(['status' => 'success', 'message' => 'All dashboard caches refreshed']);
        }
        
        $this->dashboardService->getDashboardStats($userId, true);
        
        return response()->json([
            'status' => 'success',
            'message' => 'Dashboard cache refreshed'
        ]);
    }
}
