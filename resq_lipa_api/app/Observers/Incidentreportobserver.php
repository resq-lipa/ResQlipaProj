<?php

namespace App\Observers;

use App\Models\IncidentReport;
use App\Models\Notification;


class IncidentReportObserver
{
    public function created(IncidentReport $report): void
    {
        $barangay = $report->assigned_barangay ?? $report->barangay;

        if (empty($barangay)) {
            // No barangay to route to — nothing to notify.
            return;
        }

        $type = $report->category ?? 'Incident';

        Notification::create([
            'report_id' => $report->id,
            'barangay' => $barangay,
            'title' => "New {$type}",
            'message' => "A new {$type} has been reported in Barangay {$barangay}.",
            'is_read' => false,
        ]);
    }
}