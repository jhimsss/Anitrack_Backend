<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CreateDatabaseUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:create-users';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create database users with limited privileges for security';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Creating database users with limited privileges...');

        $database = config('database.connections.mysql.database');

        DB::statement("CREATE USER IF NOT EXISTS 'anitrack_read'@'%' IDENTIFIED BY 'read_password_123'");
        DB::statement("GRANT SELECT ON {$database}.* TO 'anitrack_read'@'%'");
        $this->info('Created read-only user: anitrack_read');

        DB::statement("CREATE USER IF NOT EXISTS 'anitrack_write'@'%' IDENTIFIED BY 'write_password_123'");
        DB::statement("GRANT SELECT, INSERT, UPDATE ON {$database}.* TO 'anitrack_write'@'%'");
        $this->info('Created write user: anitrack_write');

        DB::statement("CREATE USER IF NOT EXISTS 'anitrack_admin'@'%' IDENTIFIED BY 'admin_password_123'");
        DB::statement("GRANT ALL PRIVILEGES ON {$database}.* TO 'anitrack_admin'@'%'");
        $this->info('Created admin user: anitrack_admin');

        DB::statement("CREATE USER IF NOT EXISTS 'anitrack_analytics'@'%' IDENTIFIED BY 'analytics_password_123'");
        DB::statement("GRANT SELECT ON {$database}.harvest_analytics TO 'anitrack_analytics'@'%'");
        DB::statement("GRANT SELECT ON {$database}.audit_logs TO 'anitrack_analytics'@'%'");
        DB::statement("GRANT SELECT ON {$database}.login_histories TO 'anitrack_analytics'@'%'");
        $this->info('Created analytics user: anitrack_analytics');

        DB::statement('FLUSH PRIVILEGES');

        $this->info('Database users created successfully!');
        $this->warn('Remember to update your .env file with the appropriate user credentials for different operations.');
    }
}
