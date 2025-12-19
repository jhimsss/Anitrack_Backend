<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Farm extends Model
{
    use HasFactory;

    protected $fillable = [
        'farmer_id',
        'farm_name',
        'total_area',
        'soil_type',
        'rice_variety',
        'water_source',
        'location',
        'latitude',
        'longitude',
        'boundary_coordinates',
        'elevation',
        'is_active',
         'notes',
    'user_id',
    ];

    protected $casts = [
        'boundary_coordinates' => 'array',
        'is_active' => 'boolean'
    ];

    public function farmer()
    {
        return $this->belongsTo(User::class, 'farmer_id');
    }

    public function plantingSeasons()
    {
        return $this->hasMany(PlantingSeason::class);
    }

    public function currentSeason()
    {
        return $this->hasOne(PlantingSeason::class)->where('status', 'growing')->latest();
    }

    public function harvests()
    {
        return $this->hasManyThrough(Harvest::class, PlantingSeason::class);
    }

    public function setLocationAttribute($value)
    {
        $this->attributes['location'] = \DB::raw("POINT({$value['lng']}, {$value['lat']})");
    }

    public function getLocationAttribute($value)
    {
        if (!$value) return null;
        
        $location = \DB::selectOne("SELECT ST_X({$value}) as lng, ST_Y({$value}) as lat");
        return ['lat' => $location->lat, 'lng' => $location->lng];
    }

    public function predictiveModels()
    {
        return $this->hasMany(PredictiveModel::class);
    }

}
