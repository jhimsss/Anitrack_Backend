<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PlantingSeason extends Model
{
    use HasFactory;

    protected $fillable = [
        'farm_id',
        'season_name',
        'planting_date',
        'expected_harvest_date',
        'actual_harvest_date',
        'season_type',
        'status',   
        'seed_quantity',
        'fertilizer_used',
        'pesticide_used',
        'labor_cost',
        'other_costs',
    ];

    protected $casts = [
        'planting_date' => 'date',
        'expected_harvest_date' => 'date',
        'actual_harvest_date' => 'date',
        'seed_quantity' => 'decimal:2',
        'fertilizer_used' => 'decimal:2',
        'pesticide_used' => 'decimal:2',
        'labor_cost' => 'decimal:2',
        'other_costs' => 'decimal:2',
    ];

    public function farm()
    {
        return $this->belongsTo(Farm::class);
    }

    public function harvests()
    {
        return $this->hasMany(Harvest::class);
    }

    public function isActive()
    {
        return in_array($this->status, ['planted', 'growing']);
    }

    public function getTotalCostsAttribute()
    {
        return ($this->labor_cost ?? 0) + ($this->other_costs ?? 0) + ($this->fertilizer_used ?? 0) + ($this->pesticide_used ?? 0);
    }
}
