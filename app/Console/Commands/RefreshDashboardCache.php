<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\DashboardAggregatorService;

class RefreshDashboardCache extends Command
{
    protected $signature = 'dashboard:refresh-cache {--user-id= : Refresh cache for specific user} {--all : Refresh cache for all users}';
    protected $description = 'Refresh dashboard cache data';

    public function handle(DashboardAggregatorService $dashboardService)
    {
        if ($this->option('all')) {
            $this->info('Refreshing dashboard cache for all users...');
            $dashboardService->preAggregateDashboardData();
            $this->info('Dashboard cache refreshed for all users.');
            return;
        }

        if ($userId = $this->option('user-id')) {
            $this->info("Refreshing dashboard cache for user ID: {$userId}");
            $dashboardService->getDashboardStats($userId, true);
            $this->info("Dashboard cache refreshed for user ID: {$userId}");
            return;
        }

        $this->info('Refreshing global dashboard cache...');
        $dashboardService->getDashboardStats(null, true);
        $this->info('Global dashboard cache refreshed.');
    }
}
