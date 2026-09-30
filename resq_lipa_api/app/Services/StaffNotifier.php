<?php

namespace App\Services;

use App\Models\IncidentReport;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Notifications for portal staff, shown under the bell on the web portal.
 *
 * Officials already get a notification for each new report in their barangay
 * (IncidentReportObserver, which also pushes it to the app). On top of that:
 * admins get every new report, and staff get status changes made by someone
 * else. These are rows in the same notifications table, so an official sees
 * them in the app as well and reading one on either side marks it read.
 */
class StaffNotifier
{
    public function newReport(IncidentReport $report, string $title, string $message): void
    {
        $this->send($this->admins(), $report, $title, $message);
    }

    public function statusChanged(IncidentReport $report, User $by, string $newStatus): void
    {
        $label = ReportStatusService::LABELS[$newStatus] ?? ucfirst($newStatus);
        $byName = $by->role === 'admin' ? "{$by->full_name} (admin)" : $by->full_name;
        $title = "Report {$label}";
        $message = "{$byName} marked report {$report->reference_number} as " . mb_strtolower($label) . '.';

        $recipients = $this->admins()
            ->merge($this->officialsOf($report->assigned_barangay ?: $report->barangay))
            ->reject(fn (User $user) => $user->id === $by->id)
            ->unique('id');

        $this->send($recipients, $report, $title, $message);
    }

    private function admins(): Collection
    {
        return User::where('role', 'admin')->where('account_status', 'active')->get(['id']);
    }

    private function officialsOf(?string $barangay): Collection
    {
        if (blank($barangay)) {
            return collect();
        }

        return User::where('role', 'official')
            ->where('account_status', 'active')
            ->whereRaw('LOWER(TRIM(barangay)) = ?', [mb_strtolower(trim($barangay))])
            ->get(['id']);
    }

    private function send(Collection $users, IncidentReport $report, string $title, string $message): void
    {
        foreach ($users as $user) {
            Notification::create([
                'user_id' => $user->id,
                'report_id' => $report->id,
                'barangay' => $report->assigned_barangay ?: $report->barangay ?: 'Lipa City',
                'title' => $title,
                'message' => $message,
                'is_read' => false,
            ]);
        }
    }
}
