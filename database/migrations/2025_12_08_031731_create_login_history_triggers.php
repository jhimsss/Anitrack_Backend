<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS after_user_login');
        DB::unprepared('DROP TRIGGER IF EXISTS before_user_logout');

        DB::unprepared('
            CREATE TRIGGER after_user_login
            AFTER INSERT ON personal_access_tokens
            FOR EACH ROW
            BEGIN
                DECLARE v_user_agent TEXT;
                
                -- Extract user agent from token name if available
                IF NEW.name IS NOT NULL AND NEW.name LIKE "%|%" THEN
                    SET v_user_agent = SUBSTRING_INDEX(SUBSTRING_INDEX(NEW.name, "|", -1), "|", 1);
                ELSE
                    SET v_user_agent = "Unknown";
                END IF;
                
                -- Insert login history
                INSERT INTO login_histories (
                    user_id, 
                    user_agent, 
                    login_at
                ) VALUES (
                    NEW.tokenable_id,
                    v_user_agent,
                    NOW()
                );
            END
        ');

        DB::unprepared('
            CREATE TRIGGER before_user_logout
            BEFORE DELETE ON personal_access_tokens
            FOR EACH ROW
            BEGIN
                -- Find the most recent login without a logout and update it
                UPDATE login_histories 
                SET logout_at = NOW()
                WHERE user_id = OLD.tokenable_id 
                AND logout_at IS NULL
                ORDER BY login_at DESC 
                LIMIT 1;
            END
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS after_user_login');
        DB::unprepared('DROP TRIGGER IF EXISTS before_user_logout');
    }
};
