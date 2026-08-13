<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'report_id',
        'barangay',
        'title',
        'message',
        'is_read',
        'cleared_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'cleared_at' => 'datetime',
    ];

    public function report(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(IncidentReport::class, 'report_id');
    }
}
