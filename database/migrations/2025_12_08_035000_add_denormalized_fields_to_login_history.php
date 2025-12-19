<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('login_histories', function (Blueprint $table) {
            $table->string('user_name')->after('user_id')->nullable();
            $table->string('user_email')->after('user_name')->nullable();
            $table->string('user_role')->after('user_email')->nullable();
        });

        DB::statement("
            UPDATE login_histories lh
            JOIN users u ON lh.user_id = u.id
            SET 
                lh.user_name = CONCAT(u.first_name, ' ', u.last_name),
                lh.user_email = u.email,
                lh.user_role = u.role
        ");

        DB::unprepared('CREATE TRIGGER after_user_update
            AFTER UPDATE ON users
            FOR EACH ROW
            BEGIN
                UPDATE login_histories
                SET 
                    user_name = CONCAT(NEW.first_name, " ", NEW.last_name),
                    user_email = NEW.email,
                    user_role = NEW.role
                WHERE user_id = NEW.id;
            END');
    }

    public function down(): void
    {
        Schema::table('login_histories', function (Blueprint $table) {
            $table->dropColumn(['user_name', 'user_email', 'user_role']);
        });
        
        DB::unprepared('DROP TRIGGER IF EXISTS after_user_update');
    }
};
