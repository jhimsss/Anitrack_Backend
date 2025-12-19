<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Harvest extends Model
{
    use HasFactory;

    protected $fillable = [
        'planting_season_id',
        'farm_id',
        'harvest_date',
        'yield_kg',
        'yield_per_hectare',
        'moisture_content',
        'quality_grade',
        'market_price',
        'notes'
    ];

    protected $casts = [
        'harvest_date' => 'date',
        'market_price' => 'decimal:2'
    ];
    

    public function plantingSeason()
    {
        return $this->belongsTo(PlantingSeason::class);
    }

    public function farm()
    {
        return $this->belongsTo(Farm::class);
    }
}
