<?php

namespace App\Observers;

use App\Models\IncidentReport;
use App\Models\Notification;
use App\Models\User;
use App\Services\FirebasePushService;
use App\Services\StaffNotifier;


class IncidentReportObserver
{
    public function created(IncidentReport $report): void
    {
        $barangay = $report->assigned_barangay ?? $report->barangay;

        // 'Other' is often just the interim category while Gemini finishes
        // classifying in the background; "New Other" reads badly in alerts.
        $type = in_array($report->category, [null, '', 'Other'], true) ? 'Incident' : $report->category;

        // Admins see every new report under the bell on the web portal.
        app(StaffNotifier::class)->newReport(
            $report,
            "New {$type}",
            empty($barangay) ? "A new {$type} has been reported." : "A new {$type} has been reported in Barangay {$barangay}.",
        );

        if (empty($barangay)) {
            // No barangay to route to — no officials to notify.
            return;
        }

        $officials = User::where('role', 'official')
            ->where('account_status', 'active')
            ->whereRaw('LOWER(TRIM(barangay)) = ?', [mb_strtolower(trim($barangay))])
            ->get(['id']);

        if ($officials->isEmpty()) {
            Notification::create([
                'report_id' => $report->id,
                'barangay' => $barangay,
                'title' => "New {$type}",
                'message' => "A new {$type} has been reported in Barangay {$barangay}.",
                'is_read' => false,
            ]);

            return;
        }

        foreach ($officials as $official) {
            Notification::create([
                'user_id' => $official->id,
                'report_id' => $report->id,
                'barangay' => $barangay,
                'title' => "New {$type}",
                'message' => "A new {$type} has been reported in Barangay {$barangay}.",
                'is_read' => false,
            ]);
        }

        app(FirebasePushService::class)->sendNewReportNotification(
            $barangay,
            "New {$type}",
            "A new {$type} has been reported in Barangay {$barangay}.",
            [
                'report_id' => $report->id,
                'barangay' => $barangay,
                'category' => $type,
            ]
        );
    }
}
