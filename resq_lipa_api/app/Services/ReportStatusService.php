<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\IncidentReport;
use App\Models\IncidentStatusLog;
use App\Models\Notification;
use App\Models\User;

/**
 * Changing a report's status, the same way from the app (API) and the web
 * portal: who may do it, which changes are allowed, the status history, the
 * activity log, and telling the resident.
 */
class ReportStatusService
{
    public const LABELS = [
        'pending' => 'Pending',
        'reviewing' => 'Reviewing',
        'resolved' => 'Resolved',
        'dismissed' => 'Dismissed',
    ];

    // Resolved and dismissed are final.
    public const TRANSITIONS = [
        'pending' => ['reviewing', 'resolved', 'dismissed'],
        'reviewing' => ['resolved', 'dismissed'],
        'resolved' => [],
        'dismissed' => [],
    ];

    /** @return array<int, string> statuses this report can move to next */
    public function nextStatuses(IncidentReport $report): array
    {
        return self::TRANSITIONS[$report->status ?: 'pending'] ?? [];
    }

    /** Admins can update any report; officials only reports routed to their barangay. */
    public function canUpdate(?User $user, IncidentReport $report): bool
    {
        if (! $user || $user->account_status !== 'active') {
            return false;
        }
        if ($user->role === 'admin') {
            return true;
        }
        if ($user->role !== 'official') {
            return false;
        }

        $routedTo = mb_strtolower(trim((string) ($report->assigned_barangay ?: $report->barangay)));

        return $routedTo !== '' && $routedTo === mb_strtolower(trim((string) $user->barangay));
    }

    public const AWAITING_CLASSIFICATION_MESSAGE = 'The AI is still checking the category of this report. You can update its status once it finishes, usually within a few minutes.';

    /** Low-confidence reports wait for the AI fallback, so their category is final before anyone acts on them. */
    public function awaitingClassification(IncidentReport $report): bool
    {
        return $report->gemini_status === 'pending';
    }

    /**
     * @throws StatusChangeException with a message fit to show the user
     */
    public function change(IncidentReport $report, User $user, string $newStatus, ?string $remarks = null): IncidentReport
    {
        if (! in_array($user->role, ['admin', 'official'], true)) {
            throw new StatusChangeException('You are not allowed to update report status.', 403);
        }
        if (! $this->canUpdate($user, $report)) {
            throw new StatusChangeException('This report is not assigned to your barangay.', 403);
        }
        if ($this->awaitingClassification($report)) {
            throw new StatusChangeException(self::AWAITING_CLASSIFICATION_MESSAGE, 409);
        }

        $oldStatus = $report->status ?: 'pending';
        if (! in_array($newStatus, self::TRANSITIONS[$oldStatus] ?? [], true)) {
            throw new StatusChangeException("Status cannot be changed from {$oldStatus} to {$newStatus}.", 422);
        }

        $remarks = trim((string) $remarks);

        $report->fill([
            'status' => $newStatus,
            'status_updated_at' => now(),
            'status_updated_by' => $user->id,
        ]);

        if ($newStatus === 'resolved') {
            $report->resolution_note = $remarks !== '' ? $remarks : null;
            $report->dismissal_reason = null;
        }

        if ($newStatus === 'dismissed') {
            $report->dismissal_reason = $remarks !== '' ? $remarks : 'Dismissed by authorized personnel.';
            $report->resolution_note = null;
        }

        $report->save();

        IncidentStatusLog::create([
            'incident_report_id' => $report->id,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'updated_by' => $user->id,
            'remarks' => $remarks !== '' ? $remarks : null,
        ]);

        ActivityLog::record(
            'report.status_changed',
            "Changed report {$report->reference_number} from " . ucfirst($oldStatus) . ' to ' . ucfirst($newStatus) . '.',
            $user,
            $report,
            array_filter(['from' => $oldStatus, 'to' => $newStatus, 'remarks' => $remarks]),
        );

        if ($report->user_id) {
            $title = 'Report status updated';
            $message = 'Your report is now ' . str_replace('_', ' ', $newStatus) . '.';

            Notification::create([
                'user_id' => $report->user_id,
                'report_id' => $report->id,
                'barangay' => $report->assigned_barangay ?: $report->barangay ?: 'Lipa City',
                'title' => $title,
                'message' => $message,
                'is_read' => false,
            ]);

            app(FirebasePushService::class)->sendUserNotification($report->user_id, $title, $message, [
                'report_id' => $report->id,
                'status' => $newStatus,
                'type' => 'status_update',
            ]);
        }

        app(StaffNotifier::class)->statusChanged($report, $user, $newStatus);

        return $report->fresh();
    }
}
