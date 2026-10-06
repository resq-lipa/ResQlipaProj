<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\IncidentReport;
use App\Models\Notification;
use App\Models\User;

/**
 * Reports are routed when they are submitted: to the barangay where the pin
 * is, or the nearest barangay with an active official when that one has none.
 * When an official account starts or stops counting (created, activated,
 * deactivated, moved to another barangay, deleted), the reports still Pending
 * are routed again with the same rule. Reviewing reports stay with whoever is
 * already handling them, and closed reports keep their history.
 */
class PendingReportRerouter
{
    /** @param array<int, string|null> $barangays the barangays that gained or lost an official */
    public function afterOfficialChange(array $barangays): int
    {
        $keys = collect($barangays)
            ->filter(fn ($b) => filled($b))
            ->map(fn ($b) => mb_strtolower(trim($b)))
            ->unique()
            ->values()
            ->all();

        if ($keys === []) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($keys), '?'));

        // Reports in or assigned to those barangays, plus any report passed on
        // to another barangay, which may now have a nearer one to go to.
        $reports = IncidentReport::where('status', 'pending')
            ->where(function ($q) use ($keys, $placeholders) {
                $q->whereRaw("LOWER(TRIM(barangay)) IN ($placeholders)", $keys)
                    ->orWhereRaw("LOWER(TRIM(assigned_barangay)) IN ($placeholders)", $keys)
                    ->orWhereRaw('LOWER(TRIM(assigned_barangay)) <> LOWER(TRIM(barangay))');
            })
            ->get();

        $routing = new BarangayRoutingService();
        $moved = [];

        foreach ($reports as $report) {
            $from = $report->assigned_barangay;
            $to = $routing->resolveAssignedBarangay(
                $report->barangay,
                $report->latitude !== null ? (float) $report->latitude : null,
                $report->longitude !== null ? (float) $report->longitude : null,
            );

            if (blank($to) || mb_strtolower(trim($to)) === mb_strtolower(trim((string) $from))) {
                continue;
            }

            $report->update(['assigned_barangay' => $to]);
            $moved[$to][] = $report;

            ActivityLog::record(
                'report.rerouted',
                "Passed pending report {$report->reference_number} from Barangay " . ($from ?: '(none)')
                    . " to Barangay {$to} after a change in official accounts.",
                subject: $report,
                properties: ['from' => $from, 'to' => $to, 'location' => $report->barangay],
            );
        }

        foreach ($moved as $barangay => $movedReports) {
            $this->notifyOfficials($barangay, $movedReports);
        }

        return collect($moved)->flatten()->count();
    }

    /** @param array<int, IncidentReport> $reports */
    private function notifyOfficials(string $barangay, array $reports): void
    {
        $officialIds = User::where('role', 'official')
            ->where('account_status', 'active')
            ->whereRaw('LOWER(TRIM(barangay)) = ?', [mb_strtolower(trim($barangay))])
            ->pluck('id');

        foreach ($reports as $report) {
            $type = in_array($report->category, [null, '', 'Other'], true) ? 'Incident' : $report->category;

            foreach ($officialIds as $officialId) {
                Notification::create([
                    'user_id' => $officialId,
                    'report_id' => $report->id,
                    'barangay' => $barangay,
                    'title' => "Pending {$type} passed to you",
                    'message' => "Report {$report->reference_number} in Barangay " . ($report->barangay ?: 'Unspecified')
                        . " is now assigned to Barangay {$barangay}.",
                    'is_read' => false,
                ]);
            }
        }

        // One push per barangay, so a new official isn't flooded with alerts.
        $count = count($reports);
        app(FirebasePushService::class)->sendNewReportNotification(
            $barangay,
            $count === 1 ? 'A pending report was passed to you' : "{$count} pending reports were passed to you",
            $count === 1
                ? "Report {$reports[0]->reference_number} is now assigned to Barangay {$barangay}."
                : "{$count} pending reports are now assigned to Barangay {$barangay}.",
            $count === 1 ? ['report_id' => $reports[0]->id, 'barangay' => $barangay] : ['barangay' => $barangay],
        );
    }
}
