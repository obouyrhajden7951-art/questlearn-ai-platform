<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Simulation extends Model
{
    protected $guarded = [];
    protected $casts = ['configuration' => 'array', 'validation_report' => 'array'];
}
