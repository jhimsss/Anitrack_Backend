<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->down();

        DB::unprepared('
            CREATE PROCEDURE IF NOT EXISTS log_audit(
                IN p_user_id BIGINT UNSIGNED,
                IN p_action VARCHAR(50),
                IN p_table_name VARCHAR(255),
                IN p_old_values JSON,
                IN p_new_values JSON,
                IN p_user_agent VARCHAR(255)
            )
            BEGIN
                INSERT INTO audit_logs (
                    user_id,
                    action,
                    table_name,
                    old_values,
                    new_values,
                    user_agent,
                    performed_at
                ) VALUES (
                    p_user_id,
                    p_action,
                    p_table_name,
                    p_old_values,
                    p_new_values,
                    p_user_agent,
                    NOW()
                );
            END
        ');

        DB::unprepared('
            DROP TRIGGER IF EXISTS after_users_insert;
            CREATE TRIGGER after_users_insert
            AFTER INSERT ON users
            FOR EACH ROW
            BEGIN
                CALL log_audit(
                    NEW.id,
                    "created",
                    "users",
                    NULL,
                    JSON_OBJECT(
                        "id", NEW.id,
                        "first_name", NEW.first_name,
                        "last_name", NEW.last_name,
                        "email", NEW.email,
                        "role", NEW.role,
                        "is_active", NEW.is_active,
                        "created_at", NEW.created_at,
                        "updated_at", NEW.updated_at
                    ),
                    SUBSTRING_INDEX(USER(), "@", 1)
                );
            END
        ');

        DB::unprepared('
            DROP TRIGGER IF EXISTS after_users_update;
            CREATE TRIGGER after_users_update
            AFTER UPDATE ON users
            FOR EACH ROW
            BEGIN
                -- Check if any relevant fields have changed
                IF 
                    OLD.first_name != NEW.first_name OR
                    OLD.last_name != NEW.last_name OR
                    OLD.email != NEW.email OR
                    OLD.role != NEW.role OR
                    OLD.is_active != NEW.is_active
                THEN
                    CALL log_audit(
                        NEW.id,
                        "updated",
                        "users",
                        JSON_OBJECT(
                            "first_name", OLD.first_name,
                            "last_name", OLD.last_name,
                            "email", OLD.email,
                            "role", OLD.role,
                            "is_active", OLD.is_active,
                            "updated_at", OLD.updated_at
                        ),
                        JSON_OBJECT(
                            "first_name", NEW.first_name,
                            "last_name", NEW.last_name,
                            "email", NEW.email,
                            "role", NEW.role,
                            "is_active", NEW.is_active,
                            "updated_at", NEW.updated_at
                        ),
                        SUBSTRING_INDEX(USER(), "@", 1)
                    );
                END IF;
            END
        ');

        DB::unprepared('
            DROP TRIGGER IF EXISTS before_users_delete;
            CREATE TRIGGER before_users_delete
            BEFORE DELETE ON users
            FOR EACH ROW
            BEGIN
                CALL log_audit(
                    OLD.id,
                    "deleted",
                    "users",
                    JSON_OBJECT(
                        "id", OLD.id,
                        "first_name", OLD.first_name,
                        "last_name", OLD.last_name,
                        "email", OLD.email,
                        "role", OLD.role,
                        "is_active", OLD.is_active
                    ),
                    NULL,
                    SUBSTRING_INDEX(USER(), "@", 1)
                );
            END
        ');

    $this->createAuditTrigger('farms');
    $this->createAuditTrigger('harvests');
    $this->createAuditTrigger('planting_seasons');
        
    }

    protected function createAuditTrigger($tableName)
    {
        $triggerName = "after_{$tableName}_update";
        
        $triggerSQL = "
            DROP TRIGGER IF EXISTS {$triggerName};
            CREATE TRIGGER {$triggerName}
            AFTER UPDATE ON {$tableName}
            FOR EACH ROW
            BEGIN
                DECLARE v_changed BOOLEAN DEFAULT FALSE;
                SET @changed_fields = JSON_OBJECT();
                ";

        switch ($tableName) {
            case 'farms':
                $triggerSQL .= "
                -- Check farm-specific fields
                IF OLD.farm_name != NEW.farm_name THEN
                    SET @changed_fields = JSON_SET(@changed_fields, '$.farm_name', OLD.farm_name);
                    SET v_changed = TRUE;
                END IF;
                IF OLD.soil_type != NEW.soil_type THEN
                    SET @changed_fields = JSON_SET(@changed_fields, '$.soil_type', OLD.soil_type);
                    SET v_changed = TRUE;
                END IF;
                IF OLD.rice_variety != NEW.rice_variety THEN
                    SET @changed_fields = JSON_SET(@changed_fields, '$.rice_variety', OLD.rice_variety);
                    SET v_changed = TRUE;
                END IF;
                IF OLD.water_source != NEW.water_source THEN
                    SET @changed_fields = JSON_SET(@changed_fields, '$.water_source', OLD.water_source);
                    SET v_changed = TRUE;
                END IF;
                IF OLD.total_area != NEW.total_area THEN
                    SET @changed_fields = JSON_SET(@changed_fields, '$.total_area', OLD.total_area);
                    SET v_changed = TRUE;
                END IF;";
                break;
                
            case 'harvests':
                $triggerSQL .= "
                -- Check harvests-specific fields
                IF OLD.harvest_date != NEW.harvest_date THEN
                    SET @changed_fields = JSON_SET(IFNULL(@changed_fields, '{}'), '$.harvest_date', OLD.harvest_date);
                    SET v_changed = TRUE;
                END IF;
                IF OLD.yield_kg != NEW.yield_kg THEN
                    SET @changed_fields = JSON_SET(IFNULL(@changed_fields, '{}'), '$.yield_kg', OLD.yield_kg);
                    SET v_changed = TRUE;
                END IF;
                IF OLD.yield_per_hectare != NEW.yield_per_hectare THEN
                    SET @changed_fields = JSON_SET(IFNULL(@changed_fields, '{}'), '$.yield_per_hectare', OLD.yield_per_hectare);
                    SET v_changed = TRUE;
                END IF;
                IF OLD.quality_grade != NEW.quality_grade THEN
                    SET @changed_fields = JSON_SET(IFNULL(@changed_fields, '{}'), '$.quality_grade', OLD.quality_grade);
                    SET v_changed = TRUE;
                END IF;";
                break;
                
            case 'planting_seasons':
                $triggerSQL .= "
                -- Check planting_seasons-specific fields
                IF OLD.season_name != NEW.season_name THEN
                    SET @changed_fields = JSON_SET(IFNULL(@changed_fields, '{}'), '$.season_name', OLD.season_name);
                    SET v_changed = TRUE;
                END IF;
                IF OLD.planting_date != NEW.planting_date THEN
                    SET @changed_fields = JSON_SET(IFNULL(@changed_fields, '{}'), '$.planting_date', OLD.planting_date);
                    SET v_changed = TRUE;
                END IF;
                IF OLD.expected_harvest_date != NEW.expected_harvest_date THEN
                    SET @changed_fields = JSON_SET(IFNULL(@changed_fields, '{}'), '$.expected_harvest_date', OLD.expected_harvest_date);
                    SET v_changed = TRUE;
                END IF;
                IF OLD.season_type != NEW.season_type THEN
                    SET @changed_fields = JSON_SET(IFNULL(@changed_fields, '{}'), '$.season_type', OLD.season_type);
                    SET v_changed = TRUE;
                END IF;
                IF OLD.status != NEW.status THEN
                    SET @changed_fields = JSON_SET(IFNULL(@changed_fields, '{}'), '$.status', OLD.status);
                    SET v_changed = TRUE;
                END IF;";
                break;
                
            default:
                $triggerSQL .= "
                -- Generic check for name field
                IF OLD.name != NEW.name THEN
                    SET @changed_fields = JSON_SET(@changed_fields, '$.name', OLD.name);
                    SET v_changed = TRUE;
                END IF;";
        }
        
        $triggerSQL .= "
                -- Check common fields";
                
        if (!in_array($tableName, ['harvests', 'planting_seasons'])) {
            $triggerSQL .= "
                IF OLD.is_active != NEW.is_active THEN
                    SET @changed_fields = JSON_SET(IFNULL(@changed_fields, '{}'), '$.is_active', OLD.is_active);
                    SET v_changed = TRUE;
                END IF;";
        }
        
        $triggerSQL .= "
                -- Only log if something actually changed
                IF v_changed THEN
                    CALL log_audit(
                        IFNULL(@current_user_id, NULL),
                        'updated',
                        '{$tableName}',
                        @changed_fields,
                        NULL,
                        SUBSTRING_INDEX(USER(), '@', 1)
                    );
                END IF;
            END;";
            
        DB::unprepared($triggerSQL);
}

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS after_users_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS after_users_update');
        DB::unprepared('DROP TRIGGER IF EXISTS before_users_delete');
        DB::unprepared('DROP PROCEDURE IF EXISTS log_audit');
    }
};
