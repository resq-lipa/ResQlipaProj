<?php

namespace App\Http\Controllers;

use App\Mail\RegistrationStatusMail;
use App\Mail\WelcomeMail;
use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\User;
use App\Services\ReportScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/**
 * Registration verification: while "Require barangay approval" is on, new
 * residents wait as pending until an official of the barangay they chose (or
 * any admin) approves them. Officials know their residents, which keeps the
 * work off the admins and confirms eligibility. Rejected registrations are
 * deleted (with their ID photos) so the person can sign up again.
 */
class RegistrationController extends Controller
{
    public function __construct(private ReportScope $scope)
    {
    }

    /** Pending residents this user may review: all for admins, their barangay for officials. */
    public static function reviewable(?User $reviewer): Builder
    {
        $query = User::query()->where('role', 'resident')->where('account_status', 'pending');

        if ($reviewer?->role === 'official') {
            $query->whereRaw('LOWER(TRIM(barangay)) = ?', [mb_strtolower(trim((string) $reviewer->barangay))]);
        } elseif ($reviewer?->role !== 'admin') {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public static function canReview(?User $reviewer, User $resident): bool
    {
        return static::reviewable($reviewer)->whereKey($resident->id)->exists();
    }

    public function index()
    {
        $reviewer = $this->scope->user();
        $pending = static::reviewable($reviewer)->orderBy('created_at')->get();

        // Admins also see which barangays have no official to review their residents.
        $withoutOfficial = [];
        if ($reviewer?->role === 'admin') {
            $officialBarangays = User::where('role', 'official')->where('account_status', 'active')
                ->pluck('barangay')->map(fn ($b) => mb_strtolower(trim((string) $b)))->all();
            $withoutOfficial = $pending->pluck('barangay')->filter()
                ->reject(fn ($b) => in_array(mb_strtolower(trim($b)), $officialBarangays, true))
                ->unique()->values()->all();
        }

        return view('modules.registrations', [
            'pending' => $pending,
            'approvalRequired' => AppSetting::bool(AppSetting::RESIDENT_APPROVAL, true),
            'isAdmin' => $reviewer?->role === 'admin',
            'barangay' => $reviewer?->role === 'official' ? $reviewer->barangay : null,
            'withoutOfficial' => $withoutOfficial,
        ]);
    }

    public function approve(User $user)
    {
        abort_unless(static::canReview($this->scope->user(), $user), 403, 'This registration belongs to another barangay.');

        $user->update(['account_status' => 'active']);

        ActivityLog::record(
            'account.approved',
            "Approved the registration of {$user->full_name} (@{$user->username}) from Barangay {$user->barangay}.",
            subject: $user,
            properties: ['barangay' => $user->barangay],
        );

        try {
            Mail::to($user->email)->send(new WelcomeMail($user->full_name, (string) $user->username, (string) $user->barangay, approved: true));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', "{$user->full_name} can now sign in to the app.");
    }

    public function reject(Request $request, User $user)
    {
        abort_unless(static::canReview($this->scope->user(), $user), 403, 'This registration belongs to another barangay.');

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], ['reason.required' => 'Tell the resident why the registration was rejected.']);

        $name = $user->full_name;
        $email = $user->email;
        $barangay = (string) $user->barangay;

        ActivityLog::record(
            'account.rejected',
            "Rejected the registration of {$name} (@{$user->username}) from Barangay {$barangay}.",
            subject: $user,
            properties: ['barangay' => $barangay, 'reason' => $validated['reason']],
        );

        // Deleted with its ID photos, so they can register again with correct details.
        $user->deleteAccount();

        try {
            Mail::to($email)->send(new RegistrationStatusMail('rejected', $name, $barangay, $validated['reason']));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', "The registration of {$name} was rejected and removed. They were emailed the reason.");
    }

    public function setApprovalRequired(Request $request)
    {
        $required = $request->boolean('required');
        AppSetting::setBool(AppSetting::RESIDENT_APPROVAL, $required);

        ActivityLog::record(
            'settings.updated',
            'Turned barangay approval of new residents ' . ($required ? 'on.' : 'off.'),
            properties: ['setting' => 'resident_approval', 'enabled' => $required],
        );

        return back()->with('success', $required
            ? 'Barangay approval is ON: new residents must be approved before they can sign in.'
            : 'Barangay approval is OFF: new residents can sign in right after verifying their email (for testing).');
    }
}
