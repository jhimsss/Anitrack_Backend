<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class LoginHistory extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'user_agent',
        'login_at',
        'logout_at'
    ];

    

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'login_at' => 'datetime',
        'logout_at' => 'datetime',
    ];

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that should be mutated to dates.
     *
     * @var list<string>
     */
    protected $dates = [
        'login_at',
        'logout_at',
    ];

    /**
     * Get the user that owns the login history.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include recent logins.
     */
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('login_at', '>=', now()->subDays($days));
    }

    /**
     * Scope a query to only include active sessions (not logged out).
     */
    public function scopeActiveSessions($query)
    {
        return $query->whereNull('logout_at');
    }

    /**
     * Scope a query to order by latest login.
     */
    public function scopeLatestFirst($query)
    {
        return $query->orderBy('login_at', 'desc');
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
     * Check if this session is still active.
     */
    public function isActive(): bool
    {
        return is_null($this->logout_at);
    }

    /**
     * Get the session duration in minutes.
     */
    public function getSessionDurationAttribute(): ?int
    {
        if ($this->isActive() || is_null($this->logout_at)) {
            return null;
        }

        return $this->login_at->diffInMinutes($this->logout_at);
    }

    /**
     * Get the session duration in human readable format.
     */
    public function getSessionDurationHumanAttribute(): ?string
    {
        $duration = $this->session_duration;
        
        if (is_null($duration)) {
            return 'Active';
        }

        if ($duration < 60) {
            return "{$duration} minutes";
        }

        $hours = floor($duration / 60);
        $minutes = $duration % 60;

        if ($minutes === 0) {
            return "{$hours} " . ($hours === 1 ? 'hour' : 'hours');
        }

        return "{$hours}h {$minutes}m";
    }

    /**
     * Get the browser name from user agent.
     */
    public function getBrowserAttribute(): string
    {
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
     * Get the device type from user agent.
     */
    public function getDeviceTypeAttribute(): string
    {
        $userAgent = $this->user_agent;

        if (str_contains($userAgent, 'Mobile')) {
            return 'Mobile';
        } elseif (str_contains($userAgent, 'Tablet')) {
            return 'Tablet';
        } else {
            return 'Desktop';
        }
    }

    /**
     * Get the platform/operating system from user agent.
     */
    public function getPlatformAttribute(): string
    {
        $userAgent = $this->user_agent;

        if (str_contains($userAgent, 'Windows')) {
            return 'Windows';
        } elseif (str_contains($userAgent, 'Macintosh') || str_contains($userAgent, 'Mac OS')) {
            return 'macOS';
        } elseif (str_contains($userAgent, 'Linux')) {
            return 'Linux';
        } elseif (str_contains($userAgent, 'Android')) {
            return 'Android';
        } elseif (str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad')) {
            return 'iOS';
        }

        return 'Unknown Platform';
    }

    /**
     * Record logout time for the session.
     */
    public function recordLogout(): bool
    {
        return $this->update([
            'logout_at' => now()
        ]);
    }

    /**
     * Get the login time in a formatted string.
     */
    public function getLoginTimeFormattedAttribute(): string
    {
        return $this->login_at->format('M j, Y g:i A');
    }

    /**
     * Get the logout time in a formatted string.
     */
    public function getLogoutTimeFormattedAttribute(): ?string
    {
        return $this->logout_at?->format('M j, Y g:i A');
    }

    /**
     * Get a summary of the login session.
     */
    public function getSessionSummaryAttribute(): string
    {
        $browser = $this->browser;
        $device = $this->device_type;
        
        return "{$browser} on {$device}";
    }

    /**
     * Boot function for model events.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->login_at)) {
                $model->login_at = now();
            }
        });
    }
}
