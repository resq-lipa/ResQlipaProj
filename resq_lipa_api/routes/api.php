<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Api\IncidentReportController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\DeviceTokenController;

/*
| Public: signing in, registering, password recovery and startup switches.
*/
Route::post('/login',    [UserController::class, 'apiLogin']);
Route::post('/register', [UserController::class, 'apiRegister']);
Route::post('/forgot-password/send-otp', [UserController::class, 'apiSendForgotPasswordOtp']);
Route::post('/forgot-password/reset',    [UserController::class, 'apiResetForgotPassword']);
Route::post('/register/init',       [UserController::class, 'apiRegisterInit']);
Route::post('/register/verify-otp', [UserController::class, 'apiVerifyOtp']);
Route::post('/register/resend-otp', [UserController::class, 'apiResendOtp']);

// Switches the app reads at startup / registration.
Route::get('/app-config', fn () => response()->json([
    'id_verification' => \App\Models\AppSetting::bool(\App\Models\AppSetting::ID_VERIFICATION, true),
]));

// Latest Android build, for the app's "Update available" prompt.
Route::get('/app-version', function (\App\Services\AppReleaseService $releases) {
    $release = $releases->current();
    $url = $releases->downloadUrl();

    return response()->json([
        'latest_version_code' => $url ? $release['version_code'] : 0,
        'min_version_code' => $url ? $release['min_version_code'] : 0,
        'download_url' => $url,
        'notes' => $release['notes'],
    ]);
});

/*
| Signed-in users (see App\Http\Middleware\ResolveApiUser).
*/
Route::middleware('api.user')->group(function () {
    Route::post('/logout', [UserController::class, 'apiLogout']);

    Route::post('/incident-reports', [IncidentReportController::class, 'store']);
    Route::patch('/incident-reports/{id}/status', [IncidentReportController::class, 'updateStatus']);

    Route::post('/profile/password/send-otp',   [UserController::class, 'apiSendPasswordChangeOtp']);
    Route::post('/profile/password/verify-otp', [UserController::class, 'apiVerifyPasswordChangeOtp']);
    Route::post('/profile/photo', [UserController::class, 'apiUpdateProfilePhoto']);
    Route::post('/profile/delete/send-otp', [UserController::class, 'apiSendDeleteAccountOtp']);
    Route::post('/profile/delete',          [UserController::class, 'apiDeleteAccount']);
    Route::post('/device-tokens', [DeviceTokenController::class, 'store']);

    // Live updates: the app polls this and only reloads data whose stamp changed.
    Route::get('/sync', function (\Illuminate\Http\Request $request, \App\Services\LiveSyncService $sync) {
        return response()->json([
            'reports' => $sync->reportsStamp($request->user()),
            'notifications' => $sync->notificationsStamp($request->user()),
        ]);
    });

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::post('/notifications/clear-all', [NotificationController::class, 'clearAll']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
});

// App 1.3.0+4 and older call these without a user; allowed only while the legacy switch is on.
Route::middleware('api.user:guest-legacy')->group(function () {
    Route::get('/incident-reports', [IncidentReportController::class, 'index']);
    Route::get('/incident-reports/next-reference', [IncidentReportController::class, 'nextReference']);
    Route::get('/incident-reports/{id}', [IncidentReportController::class, 'show']);
});
