<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Logistics extends Model
{
    protected $fillable = ['user_id', 'fleet_size', 'coverage_area'];
}
