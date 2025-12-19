<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PredictiveModel extends Model
{
    protected $fillable = [
        'farm_id',
        'model_type',
        'parameters',
        'predicted_yield',
        'confidence_interval',
        'prediction_date',
        'target_date',
        'notes'
    ];

    protected $casts = [
        'parameters' => 'array',
        'prediction_date' => 'date',
        'target_date' => 'date'
    ];

    public function farm()
    {
        return $this->belongsTo(Farm::class);
    }
}
