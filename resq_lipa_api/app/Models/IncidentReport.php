<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentReport extends Model
{
    protected $fillable = [
        'user_id',
        'client_request_id',
        'reference_number',
        'category', 'description', 'location_mode',
        'latitude', 'longitude', 'manual_location',
        'place_name', 'barangay', 'assigned_barangay',
        'reporter_name', 'reporter_contact',
        'photos',
        'status', 'status_updated_at', 'status_updated_by',
        'resolution_note', 'dismissal_reason',
        'ai_category', 'ai_confidence', 'is_flagged_false',
        'ai_source', 'ai_reason', 'ml_category', 'ml_confidence',
        'gemini_status', 'gemini_attempts',
    ];

    protected $casts = [
        'photos'           => 'array',
        'latitude'         => 'float',
        'longitude'        => 'float',
        'status_updated_at'=> 'datetime',
        'ai_confidence'    => 'float',
        'ml_confidence'    => 'float',
        'is_flagged_false' => 'boolean',
        'gemini_attempts'  => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function (IncidentReport $report) {
            if (empty($report->reference_number)) {
                $report->reference_number = self::generateReferenceNumber();
            }
        });
    }

    // Format: RQL-2026-0001, RQL-2026-0002, ... resets numbering each year.
    // Wrapped in a transaction with a row lock so concurrent submissions
    // (e.g. several residents reporting the same incident at once) can't
    // read the same "last" number and collide on the unique constraint.
    public static function generateReferenceNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "RQL-{$year}-";

        return \Illuminate\Support\Facades\DB::transaction(function () use ($prefix) {
            $lastForYear = self::where('reference_number', 'like', "{$prefix}%")
                ->orderByDesc('reference_number')
                ->lockForUpdate()
                ->value('reference_number');

            $nextSequence = 1;
            if ($lastForYear) {
                $lastSequence = (int) substr($lastForYear, strlen($prefix));
                $nextSequence = $lastSequence + 1;
            }

            return $prefix . str_pad($nextSequence, 4, '0', STR_PAD_LEFT);
        });
    }

    public function notifications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Notification::class, 'report_id');
    }

    public function statusLogs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(IncidentStatusLog::class);
    }

    public function aiTrainingSamples(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AiTrainingSample::class);
    }
}
