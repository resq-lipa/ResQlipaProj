<?php

namespace App\Services;

use App\Models\IncidentReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Which reports the logged-in web user may see. Admins see the whole city;
 * a barangay official sees the reports routed to their barangay, the same
 * rule as the app (the map is the one exception: it stays city-wide).
 */
class ReportScope
{
    private ?User $user = null;
    private bool $loaded = false;

    public function user(): ?User
    {
        if (! $this->loaded) {
            $this->user = User::find(session('user_id'));
            $this->loaded = true;
        }

        return $this->user;
    }

    public function isOfficial(): bool
    {
        return $this->user()?->role === 'official';
    }

    /** The official's barangay, or null for admins (no limit). */
    public function barangay(): ?string
    {
        return $this->isOfficial() ? (string) $this->user()->barangay : null;
    }

    public function apply(Builder $query): Builder
    {
        $barangay = $this->barangay();
        if ($barangay === null) {
            return $query;
        }

        $key = mb_strtolower(trim($barangay));

        return $query->where(function ($q) use ($key) {
            $q->whereRaw('LOWER(TRIM(assigned_barangay)) = ?', [$key])
                ->orWhere(fn ($f) => $f->whereNull('assigned_barangay')->whereRaw('LOWER(TRIM(barangay)) = ?', [$key]));
        });
    }

    public function allows(IncidentReport $report): bool
    {
        $barangay = $this->barangay();
        if ($barangay === null) {
            return true;
        }

        $routedTo = $report->assigned_barangay ?: $report->barangay;

        return $routedTo !== null && mb_strtolower(trim($routedTo)) === mb_strtolower(trim($barangay));
    }
}
