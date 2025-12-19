<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class UserProfile extends Model
{
    protected $fillable = [
        'user_id',
        'phone',
        'barangay',
        'municipality',
        'province',
        'birthdate',
        'years_farming',
    ];

    protected $casts = [
        'birthdate' => 'date',
    ];

    protected function phone(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if (!$value) return null;
                try {
                    return decrypt($value);
                } catch (\Exception $e) {
                    return $value;
                }
            },
            set: fn ($value) => $value ? encrypt($value) : null,
        );
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
