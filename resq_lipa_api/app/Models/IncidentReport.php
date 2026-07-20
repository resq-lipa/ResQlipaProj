<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentReport extends Model
{
    protected $fillable = [
        'user_id',
        'reference_number',
        'category', 'description', 'location_mode',
        'latitude', 'longitude', 'manual_location',
        'place_name', 'barangay', 'assigned_barangay',
        'reporter_name', 'reporter_contact',
        'photos', 'status', 'priority',
        'ai_category', 'ai_confidence', 'is_flagged_false',
    ];

    protected $casts = [
        'photos'           => 'array',
        'latitude'         => 'float',
        'longitude'        => 'float',
        'ai_confidence'    => 'float',
        'is_flagged_false' => 'boolean',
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

    // Format: RQL-2026-0001, RQL-2026-0002, ... resets numbering each year
    public static function generateReferenceNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "RQL-{$year}-";

        $lastForYear = self::where('reference_number', 'like', "{$prefix}%")
            ->orderByDesc('reference_number')
            ->value('reference_number');

        $nextSequence = 1;
        if ($lastForYear) {
            $lastSequence = (int) substr($lastForYear, strlen($prefix));
            $nextSequence = $lastSequence + 1;
        }

        return $prefix . str_pad($nextSequence, 4, '0', STR_PAD_LEFT);
    }

    public function notifications(): \Illuminate\Database\Eloquent\Relations\HasMany
{
    return $this->hasMany(\App\Models\Notification::class, 'report_id');
}
}
