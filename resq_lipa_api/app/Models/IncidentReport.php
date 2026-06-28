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
        'ai_category', 'ai_confidence', 'is_flagged_false',
    ];

    protected $casts = [
        'photos' => 'array',
    ];
}