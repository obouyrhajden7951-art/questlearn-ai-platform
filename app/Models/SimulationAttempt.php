<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SimulationAttempt extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['answers' => 'array', 'started_at' => 'datetime', 'completed_at' => 'datetime'];
}
