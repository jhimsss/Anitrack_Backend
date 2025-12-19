<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\AsArrayObject;
use Illuminate\Database\Eloquent\Casts\ArrayObject;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;


class AuditLog extends Model
{
     use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'action',
        'table_name',
        'old_values',
        'new_values',
        'user_agent',
        'performed_at'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'old_values' => AsArrayObject::class,
        'new_values' => AsArrayObject::class,
        'performed_at' => 'datetime',
    ];

    /**
     * The attributes that should be mutated to dates.
     *
     * @var list<string>
     */
    protected $dates = [
        'performed_at',
    ];

    /**
     * Get the user that performed the action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include recent audit logs.
     */
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('performed_at', '>=', now()->subDays($days));
    }

    /**
     * Scope a query to filter by action type.
     */
    public function scopeAction($query, $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope a query to filter by table name.
     */
    public function scopeTable($query, $tableName)
    {
        return $query->where('table_name', $tableName);
    }

    /**
     * Scope a query to filter by user role through user relationship.
     */
    public function scopeByUserRole($query, $role)
    {
        return $query->whereHas('user', function ($q) use ($role) {
            $q->where('role', $role);
        });
    }

    /**
     * Scope a query to order by latest actions first.
     */
    public function scopeLatestFirst($query)
    {
        return $query->orderBy('performed_at', 'desc');
    }

    /**
     * Scope a query to include only actions with data changes.
     */
    public function scopeWithChanges($query)
    {
        return $query->where(function ($q) {
            $q->whereNotNull('old_values')
              ->orWhereNotNull('new_values');
        });
    }

    /**
     * Get the performer name (user or system).
     */
    public function getPerformerNameAttribute(): string
    {
        if ($this->user_id) {
            return $this->user ? $this->user->full_name : 'User #' . $this->user_id;
        }

        return 'System';
    }

    /**
     * Get the action description in a readable format.
     */
    public function getActionDescriptionAttribute(): string
    {
        $actions = [
            'create' => 'created',
            'update' => 'updated',
            'delete' => 'deleted',
            'login' => 'logged in',
            'logout' => 'logged out',
            'export' => 'exported',
            'import' => 'imported',
        ];

        return $actions[$this->action] ?? $this->action;
    }

    /**
     * Get the formatted performed time.
     */
    public function getPerformedAtFormattedAttribute(): string
    {
        return $this->performed_at->format('M j, Y g:i A');
    }

    /**
     * Get the time ago in human readable format.
     */
    public function getTimeAgoAttribute(): string
    {
        return $this->performed_at->diffForHumans();
    }

    /**
     * Check if this audit log has changes recorded.
     */
    public function getHasChangesAttribute(): bool
    {
        return !empty($this->old_values) || !empty($this->new_values);
    }

    /**
     * Get the changed fields for update actions.
     */
    public function getChangedFieldsAttribute(): array
    {
        if ($this->action !== 'update' || empty($this->old_values) || empty($this->new_values)) {
            return [];
        }

        $changedFields = [];
        $oldValues = (array) $this->old_values;
        $newValues = (array) $this->new_values;

        foreach ($newValues as $field => $newValue) {
            $oldValue = $oldValues[$field] ?? null;
            if ($oldValue != $newValue) {
                $changedFields[] = [
                    'field' => $field,
                    'old_value' => $oldValue,
                    'new_value' => $newValue
                ];
            }
        }

        return $changedFields;
    }

    /**
     * Get a summary of the changes made.
     */
    public function getChangesSummaryAttribute(): string
    {
        if (!$this->has_changes) {
            return 'No data changes';
        }

        switch ($this->action) {
            case 'create':
                return 'Created new record with ' . count((array) $this->new_values) . ' fields';
            case 'update':
                $changedCount = count($this->changed_fields);
                return "Updated {$changedCount} field" . ($changedCount !== 1 ? 's' : '');
            case 'delete':
                return 'Deleted record with ' . count((array) $this->old_values) . ' fields';
            default:
                return 'Performed ' . $this->action;
        }
    }

    /**
     * Get the browser name from user agent.
     */
    public function getBrowserAttribute(): string
    {
        if (empty($this->user_agent)) {
            return 'Unknown';
        }

        $userAgent = $this->user_agent;

        if (str_contains($userAgent, 'MSIE') || str_contains($userAgent, 'Trident/')) {
            return 'Internet Explorer';
        } elseif (str_contains($userAgent, 'Edge')) {
            return 'Microsoft Edge';
        } elseif (str_contains($userAgent, 'Chrome')) {
            return 'Google Chrome';
        } elseif (str_contains($userAgent, 'Firefox')) {
            return 'Mozilla Firefox';
        } elseif (str_contains($userAgent, 'Safari')) {
            return 'Safari';
        } elseif (str_contains($userAgent, 'Opera') || str_contains($userAgent, 'OPR/')) {
            return 'Opera';
        } elseif (str_contains($userAgent, 'PostmanRuntime') || str_contains($userAgent, 'Insomnia')) {
            return 'API Client';
        } elseif (str_contains($userAgent, 'Dart') || str_contains($userAgent, 'Flutter')) {
            return 'Mobile App';
        }

        return 'Unknown Browser';
    }

    /**
     * Log a new audit entry.
     */
    public static function log(string $action, string $tableName, ?array $oldValues = null, ?array $newValues = null, ?int $userId = null, ?string $userAgent = null): self
    {
        return DB::transaction(function () use ($userId, $action, $tableName, $oldValues, $newValues, $userAgent) {
            return static::create([
                'user_id' => $userId ?? auth()->id(),
                'action' => $action,
                'table_name' => $tableName,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'user_agent' => $userAgent ?? request()->userAgent(),
                'performed_at' => now(),
            ]);
        });
    }

    /**
     * Boot function for model events.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->performed_at)) {
                $model->performed_at = now();
            }
        });
    }


}
