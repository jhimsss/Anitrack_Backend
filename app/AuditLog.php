<?php

namespace App;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

trait Auditable
{
    protected static function bootAuditable()
    {
        static::created(function($model) {
            $model->logAudit('created', $model->getAttributes());
        });

        static::updated(function($model) {
            $model->logAudit('updated', $model->getOriginal(), $model->getChanges());
        });

        static::deleted(function($model) {
            $model->logAudit('deleted', $model->getOriginal());
        });
    }

    protected function logAudit($action, $oldValues = null, $newValues = null)
    {
        $user = Auth::user();
        
        DB::transaction(function () use ($user, $action, $oldValues, $newValues) {
            AuditLog::create([
                'user_id' => $user ? $user->id : null,
                'action' => $action,
                'table_name' => $this->getTable(),
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'user_agent' => request()->header('User-Agent'),
                'ip_address' => request()->ip(),
                'performed_at' => now()
            ]);
        });
    }
}
