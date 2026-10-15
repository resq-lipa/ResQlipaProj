<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;
use Throwable;

class ActivityLog extends Model
{
    const UPDATED_AT = null;

    public const ACTIONS = [
        'auth.login' => 'Signed in',
        'auth.login_failed' => 'Failed sign-in',
        'auth.logout' => 'Signed out',
        'auth.password_reset_requested' => 'Requested password reset',
        'auth.password_reset' => 'Reset password',
        'auth.password_changed' => 'Changed password',
        'account.registered' => 'Registered',
        'account.created' => 'Created account',
        'account.updated' => 'Updated account',
        'account.status_changed' => 'Changed account status',
        'account.approved' => 'Approved registration',
        'account.rejected' => 'Rejected registration',
        'account.deleted' => 'Deleted account',
        'account.documents_viewed' => 'Viewed ID documents',
        'account.photo_updated' => 'Updated profile photo',
        'report.submitted' => 'Submitted report',
        'report.status_changed' => 'Changed report status',
        'report.rerouted' => 'Re-routed report',
        'report.exported' => 'Exported reports',
        'settings.updated' => 'Changed a setting',
    ];

    public const GROUPS = [
        'auth' => 'Sign-ins & passwords',
        'account' => 'Accounts',
        'report' => 'Reports',
        'settings' => 'Settings',
    ];

    protected $fillable = [
        'user_id',
        'user_name',
        'user_role',
        'action',
        'description',
        'subject_type',
        'subject_id',
        'properties',
        'source',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'properties' => 'array',
    ];

    protected static function booted(): void
    {
        // The trail is append-only: entries are never edited or removed by the app.
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }

    // Web requests default to the signed-in portal user; API calls have no session, so pass the user.
    public static function record(
        string $action,
        string $description,
        ?User $user = null,
        ?Model $subject = null,
        array $properties = [],
    ): void {
        $request = request();
        $source = $request->route() === null ? 'system' : ($request->is('api/*') ? 'app' : 'web');

        if ($user === null && $source === 'web' && session()->has('user_id')) {
            $user = User::find(session('user_id'));
        }

        if ($source === 'app') {
            $user ??= $request->user();

            // Older app builds send no sign-in token, so who they claim to be is unverified.
            if ($request->attributes->get('legacy_client')) {
                $properties['legacy_client'] = true;
            }
        }

        // An audit entry must never block the action it describes.
        try {
            static::create([
                'user_id' => $user?->id,
                'user_name' => $user?->full_name,
                'user_role' => $user?->role,
                'action' => $action,
                'description' => $description,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'properties' => $properties ?: null,
                'source' => $source,
                'ip_address' => $source === 'system' ? null : $request->ip(),
                'user_agent' => $source === 'system' ? null : mb_substr((string) $request->userAgent(), 0, 500),
            ]);
        } catch (Throwable $e) {
            Log::error('Activity log entry could not be saved.', ['action' => $action, 'error' => $e->getMessage()]);
        }
    }
}
