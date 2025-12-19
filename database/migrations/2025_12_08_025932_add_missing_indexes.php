<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $indexes = DB::select("SHOW INDEXES FROM login_histories WHERE Key_name = 'login_histories_user_id_login_at_index'");
        if (count($indexes) === 0) {
            Schema::table('login_histories', function (Blueprint $table) {
                $table->index(['user_id', 'login_at']);
            });
        }

        $indexes = DB::select("SHOW INDEXES FROM audit_logs WHERE Key_name = 'audit_logs_user_id_performed_at_index'");
        if (count($indexes) === 0) {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->index(['user_id', 'performed_at']);
            });
        }

        $indexes = DB::select("SHOW INDEXES FROM audit_logs WHERE Key_name = 'audit_logs_table_name_index'");
        if (count($indexes) === 0) {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->index('table_name');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (app()->environment('local', 'testing')) {
            Schema::table('login_histories', function (Blueprint $table) {
                $table->dropIndex(['user_id', 'login_at']);
            });

            Schema::table('audit_logs', function (Blueprint $table) {
                $table->dropIndex(['user_id', 'performed_at']);
                $table->dropIndex(['table_name']);
            });
        }
    }
};
