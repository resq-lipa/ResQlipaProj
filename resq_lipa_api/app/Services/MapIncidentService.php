<?php

namespace App\Services;

use App\Models\IncidentReport;
use Illuminate\Support\Str;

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
                ...$this->details($incident, $scope->allows($incident)),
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

    /**
     * What the pin's popup shows beyond the basics. Left empty for reports
     * the viewer cannot open (another barangay's, for officials).
     */
    private function details(IncidentReport $incident, bool $allowed): array
    {
        return [
            'description' => $allowed ? Str::limit(trim((string) $incident->description), 220) : null,
            'place' => $allowed ? ($incident->place_name ?: $incident->manual_location) : null,
            'photos' => $allowed
                ? array_map(fn (int $index) => route('incidents.photo', [$incident->id, $index]), array_keys(array_values($incident->photos ?: [])))
                : [],
        ];
    }
}
