<?php

namespace App\Observers;

use App\Models\User;
use App\Services\PendingReportRerouter;

// When a barangay gains or loses an active official, its pending reports are routed again.
class UserObserver
{
    public function saved(User $user): void
    {
        // On create the original values are still empty, so $before is null.
        $before = $this->officialBarangay(
            $user->getOriginal('role'),
            $user->getOriginal('account_status'),
            $user->getOriginal('barangay'),
        );
        $after = $this->officialBarangay($user->role, $user->account_status, $user->barangay);

        if (mb_strtolower(trim((string) $before)) !== mb_strtolower(trim((string) $after))) {
            app(PendingReportRerouter::class)->afterOfficialChange([$before, $after]);
        }
    }

    public function deleted(User $user): void
    {
        if ($barangay = $this->officialBarangay($user->role, $user->account_status, $user->barangay)) {
            app(PendingReportRerouter::class)->afterOfficialChange([$barangay]);
        }
    }

    private function officialBarangay(?string $role, ?string $status, ?string $barangay): ?string
    {
        return $role === 'official' && $status === 'active' && filled($barangay) ? $barangay : null;
    }
}
