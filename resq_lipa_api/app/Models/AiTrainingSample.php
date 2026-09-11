<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiTrainingSample extends Model
{
    protected $fillable = [
        'incident_report_id',
        'report_text',
        'ml_category',
        'ml_confidence',
        'ai_category',
        'ai_confidence',
        'ai_reason',
        'status',
        'reviewed_by',
        'reviewed_at',
        'exported_at',
    ];

    protected $casts = [
        'ml_confidence' => 'float',
        'ai_confidence' => 'float',
        'reviewed_at' => 'datetime',
        'exported_at' => 'datetime',
    ];

    public function incidentReport(): BelongsTo
    {
        return $this->belongsTo(IncidentReport::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
