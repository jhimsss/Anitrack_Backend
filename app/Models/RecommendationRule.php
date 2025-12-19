<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecommendationRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'crop_type',
        'variety',
        'season_type',
        'phase',
        'conditions',
        'recommendation_text',
        'priority',
    ];

    protected $casts = [
        'conditions' => 'array',
    ];
}
