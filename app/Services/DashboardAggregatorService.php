<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class DashboardAggregatorService
{
    protected $cacheTtl = 3600; 

    /**
     * Get dashboard statistics
     */
    public function getDashboardStats($userId = null, $forceRefresh = false)
    {
        $cacheKey = 'dashboard_stats_' . ($userId ?? 'all');
        
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($userId) {
            return [
                'daily_logins' => $this->getDailyLoginStats($userId),
                'user_activity' => $this->getUserActivityStats($userId),
                'farm_metrics' => $this->getFarmMetrics($userId),
                'last_updated' => now()->toDateTimeString(),
            ];
        });
    }

    /**
     * Get daily login statistics
     */
    protected function getDailyLoginStats($userId = null)
    {
        $query = DB::table('login_histories')
            ->select(
                DB::raw('DATE(login_at) as date'),
                DB::raw('COUNT(*) as login_count'),
                DB::raw('COUNT(DISTINCT user_id) as unique_users')
            )
            ->where('login_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date');

        if ($userId) {
            $query->where('user_id', $userId);
        }

        return $query->get();
    }

    /**
     * Get user activity statistics
     */
    protected function getUserActivityStats($userId = null)
    {
        $query = DB::table('audit_logs')
            ->select(
                'action',
                DB::raw('COUNT(*) as count')
            )
            ->where('performed_at', '>=', now()->subDays(7))
            ->groupBy('action');

        if ($userId) {
            $query->where('user_id', $userId);
        }

        return $query->get()->pluck('count', 'action');
    }

    /**
     * Get farm-related metrics
     */
    protected function getFarmMetrics($userId = null)
    {
        $query = DB::table('farms')
            ->select(
                DB::raw('COUNT(*) as total_farms'),
                DB::raw('SUM(CASE WHEN status = "active" THEN 1 ELSE 0 END) as active_farms'),
                DB::raw('AVG(area_size) as avg_farm_size')
            );

        if ($userId) {
            $query->where('user_id', $userId);
        }

        return (array) $query->first();
    }

    /**
     * Pre-aggregate data for faster dashboard loading
     */
    public function preAggregateDashboardData()
    {
        $this->getDashboardStats(null, true); 
        
        $activeUsers = DB::table('login_histories')
            ->select('user_id')
            ->where('login_at', '>=', now()->subDays(7))
            ->distinct()
            ->pluck('user_id');

        foreach ($activeUsers as $userId) {
            $this->getDashboardStats($userId, true);
        }
    }
}
