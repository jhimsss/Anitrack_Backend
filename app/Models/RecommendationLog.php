<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecommendationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'planting_season_id',
        'user_id',
        'type',
        'input_context',
        'output_recommendation',
    ];

    public function plantingSeason()
    {
        return $this->belongsTo(PlantingSeason::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
