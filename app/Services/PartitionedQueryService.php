<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Query\Builder;

class PartitionedQueryService
{
    /**
     * Query login history with partition pruning
     *
     * @param array $filters
     * @return \Illuminate\Database\Query\Builder
     */
    public function queryLoginHistory(array $filters = []): Builder
    {
        $query = DB::table('login_histories');
        
        if (isset($filters['start_date']) && $filters['start_date']) {
            $query->whereDate('login_at', '>=', $filters['start_date']);
        }
        
        if (isset($filters['end_date']) && $filters['end_date']) {
            $query->whereDate('login_at', '<=', $filters['end_date']);
        }
        
        if (isset($filters['user_id']) && $filters['user_id']) {
            $query->where('user_id', $filters['user_id']);
        }
        
        return $query;
    }
    
    /**
     * Query audit logs with partition-aware filtering
     * 
     * @param array $filters
     * @return \Illuminate\Database\Query\Builder
     */
    public function queryAuditLogs(array $filters = []): Builder
    {
        $query = DB::table('audit_logs')
            ->select([
                'audit_logs.*',
                'audit_log_details.old_values',
                'audit_log_details.new_values'
            ])
            ->leftJoin('audit_log_details', 'audit_logs.id', '=', 'audit_log_details.audit_log_id');
        
        if (isset($filters['start_date']) && $filters['start_date']) {
            $query->whereDate('audit_logs.performed_at', '>=', $filters['start_date']);
        }
        
        if (isset($filters['end_date']) && $filters['end_date']) {
            $query->whereDate('audit_logs.performed_at', '<=', $filters['end_date']);
        }
        
        if (isset($filters['user_id']) && $filters['user_id']) {
            $query->where('audit_logs.user_id', $filters['user_id']);
        }
        
        if (isset($filters['table_name']) && $filters['table_name']) {
            $query->where('audit_logs.table_name', $filters['table_name']);
        }
        
        if (isset($filters['action']) && $filters['action']) {
            $query->where('audit_logs.action', $filters['action']);
        }
        
        return $query;
    }
    
    /**
     * Get partition information for monitoring
     * 
     * @param string $table
     * @return array
     */
    public function getPartitionInfo(string $table): array
    {
        if (!in_array($table, ['login_histories'])) {
            throw new \InvalidArgumentException("Table {$table} is not partitioned or not supported.");
        }
        
        return DB::select("
            SELECT 
                PARTITION_NAME,
                PARTITION_DESCRIPTION,
                TABLE_ROWS,
                DATA_LENGTH,
                INDEX_LENGTH,
                DATA_FREE
            FROM INFORMATION_SCHEMA.PARTITIONS 
            WHERE TABLE_NAME = ? 
            AND TABLE_SCHEMA = DATABASE()
            ORDER BY PARTITION_ORDINAL_POSITION
        ", [$table]);
    }
    
    /**
     * Archive and remove old login history data
     * 
     * @param string $olderThan Date string (Y-m-d)
     * @return int Number of rows archived
     */
    public function archiveOldLoginHistory(string $olderThan): int
    {
        $this->createLoginHistoryArchiveTable();
        
        $result = DB::transaction(function () use ($olderThan) {
            $inserted = DB::insert(
                'INSERT INTO login_histories_archive 
                 SELECT * FROM login_histories WHERE login_at < ?', 
                [$olderThan]
            );
            
            if ($inserted) {
                return DB::delete(
                    'DELETE FROM login_histories WHERE login_at < ?',
                    [$olderThan]
                );
            }
            
            return 0;
        });
        
        return $result;
    }
    
    /**
     * Create login history archive table if it doesn't exist
     */
    protected function createLoginHistoryArchiveTable(): void
    {
        if (!Schema::hasTable('login_histories_archive')) {
            DB::statement('CREATE TABLE login_histories_archive LIKE login_histories');
            
            DB::statement('ALTER TABLE login_histories_archive REMOVE PARTITIONING');
            
            Schema::table('login_histories_archive', function ($table) {
                $table->index('login_at');
                $table->index('user_id');
            });
        }
    }
}
