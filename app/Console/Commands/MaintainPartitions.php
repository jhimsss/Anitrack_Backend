<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MaintainPartitions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'partitions:maintain {--months=3 : Number of months to maintain in advance}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Maintain database table partitions';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if (config('database.default') !== 'mysql') {
            $this->error('Partitioning is only supported on MySQL/MariaDB.');
            return Command::FAILURE;
        }

        $monthsAhead = (int) $this->option('months');
        $this->maintainLoginHistoryPartitions($monthsAhead);
        
        $this->info('Partition maintenance completed successfully.');
        return Command::SUCCESS;
    }

    /**
     * Maintain login_histories table partitions
     *
     * @param int $monthsAhead Number of months to maintain in advance
     * @return void
     */
    protected function maintainLoginHistoryPartitions(int $monthsAhead): void
    {
        try {
            $now = now();
            $futureDate = $now->copy()->addMonths($monthsAhead);
            
            $partitions = DB::select("
                SELECT PARTITION_NAME, PARTITION_DESCRIPTION
                FROM INFORMATION_SCHEMA.PARTITIONS 
                WHERE TABLE_NAME = 'login_histories' 
                AND TABLE_SCHEMA = DATABASE()
                AND PARTITION_NAME IS NOT NULL
            ");

            $existingPartitions = collect($partitions)
                ->pluck('PARTITION_NAME')
                ->filter()
                ->toArray();

            $requiredPartitions = [];
            $current = $now->copy()->startOfMonth();
            
            while ($current <= $futureDate) {
                $partitionName = 'p_' . $current->format('Y_m');
                $requiredPartitions[$partitionName] = $current->format('Y-m-01');
                $current->addMonth();
            }

            if (!in_array('p_future', $existingPartitions)) {
                $requiredPartitions['p_future'] = 'MAXVALUE';
            }

            $sql = "ALTER TABLE login_histories PARTITION BY RANGE (TO_DAYS(login_at)) (";
            
            foreach ($requiredPartitions as $name => $date) {
                if ($date === 'MAXVALUE') {
                    $sql .= "\n    PARTITION {$name} VALUES LESS THAN MAXVALUE,";
                } else {
                    $nextMonth = (new \DateTime($date))->modify('+1 month')->format('Y-m-d');
                    $sql .= "\n    PARTITION {$name} VALUES LESS THAN (TO_DAYS('{$nextMonth}')),";
                }
            }
            
            $sql = rtrim($sql, ',') . "\n)";
            
            DB::statement($sql);
            
            $this->info('Login history partitions maintained successfully.');
            
        } catch (\Exception $e) {
            Log::error('Failed to maintain login history partitions: ' . $e->getMessage());
            $this->error('Failed to maintain login history partitions: ' . $e->getMessage());
        }
    }
}
