<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IncidentReport extends Model
{
    protected $fillable = [
        'category', 'description', 'location_mode',
        'latitude', 'longitude', 'manual_location',
        'reporter_name', 'reporter_contact',
        'photos', 'status',
    ];

    protected $casts = [
        'photos' => 'array',
    ];
}