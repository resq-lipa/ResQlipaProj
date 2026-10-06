<?php

namespace App\Services;

use App\Models\IncidentReport;

/** Incident data for the web Interactive Map (page load and live updates). */
class MapIncidentService
{
    /** @return array<int, array<string, mixed>> */
    public function all(): array
    {
        $scope = app(ReportScope::class);

        return IncidentReport::orderByDesc('created_at')
            ->get()
            ->map(fn (IncidentReport $incident) => [
                'id' => $incident->id,
                'reportId' => $incident->reference_number
                    ?: 'RQL-' . ($incident->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad((string) $incident->id, 4, '0', STR_PAD_LEFT),
                'category' => $incident->category ?: ($incident->ai_category ?: 'Incident'),
                'status' => $incident->status ?: 'pending',
                // Where it happened; handledBy differs when it was passed to
                // the nearest barangay with an official.
                'barangay' => $incident->barangay ?: $incident->assigned_barangay,
                'handledBy' => $incident->assigned_barangay ?: $incident->barangay,
                'lat' => $incident->latitude !== null ? (float) $incident->latitude : null,
                'lng' => $incident->longitude !== null ? (float) $incident->longitude : null,
                'createdAt' => $incident->created_at?->toIso8601String(),
                'url' => route('incidents.show', $incident->id),
                // Officials see the whole city on the map but can only open
                // reports routed to their own barangay.
                'mine' => $scope->allows($incident),
            ])
            ->all();
    }
}
