<?php

namespace App\Services;

use App\Models\IncidentReport;
use App\Models\Notification;
use App\Models\User;

/**
 * Cheap "has anything changed?" fingerprints for live updates.
 *
 * The web portal and the app poll these every few seconds and only reload
 * their real data when a fingerprint changes. Each fingerprint is the row
 * count plus the newest updated_at, so inserts, edits and deletes all show up.
 */
class LiveSyncService
{
    /** Reports a user can see: their own for residents, all for staff. */
    public function reportsStamp(?User $user): string
    {
        $query = IncidentReport::query();

        if ($user && $user->role === 'resident') {
            $query->where('user_id', $user->id);
        }

        return $this->stamp($query);
    }

    public function notificationsStamp(?User $user): string
    {
        if (! $user) {
            return '0';
        }

        $query = Notification::where('user_id', $user->id)->whereNull('cleared_at');
        $unread = (clone $query)->where('is_read', false)->count();

        return $this->stamp($query) . ':' . $unread;
    }

    /** Everything the web portal shows: reports and accounts. */
    public function portalStamp(): string
    {
        return $this->stamp(IncidentReport::query()) . '|' . $this->stamp(User::query());
    }

    private function stamp($query): string
    {
        $row = $query->toBase()
            ->selectRaw('count(*) as total, max(updated_at) as latest')
            ->first();

        return ($row->total ?? 0) . '@' . ($row->latest ?? '');
    }
}
