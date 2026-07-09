<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\UserController;
use App\Models\IncidentReport;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Public Routes (No Login Required)
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('auth.login');
});

Route::get('/login', [UserController::class, 'loginPage']);
Route::post('/login', [UserController::class, 'webLogin']);

Route::get('/forgot-password', [UserController::class, 'forgotPasswordPage']);
Route::post('/forgot-password', [UserController::class, 'sendResetOtp']);

Route::get('/forgot-password/verify', [UserController::class, 'forgotPasswordVerifyPage']);
Route::post('/forgot-password/reset', [UserController::class, 'resetPassword']);

/*
|--------------------------------------------------------------------------
| Logged-in Users (Admin + Official)
|--------------------------------------------------------------------------
*/

Route::middleware('auth.session')->group(function () {

    Route::get('/dashboard', function () {
        return view('modules.dashboard');
    });

    Route::get('/incidents', function () {
        $incidents = IncidentReport::orderByDesc('created_at')->get();

        return view('modules.incidents', compact('incidents'));
    })->name('incidents.index');

    Route::get('/incidents/{incident}', function (IncidentReport $incident) {
        return view('modules.incident-show', compact('incident'));
    })->name('incidents.show');

    Route::get('/incidents/{incident}/photo/{index}', function (IncidentReport $incident, int $index) {
        $photos = $incident->photos ?: [];
        $path = $photos[$index] ?? null;

        abort_unless($path && Storage::disk('public')->exists($path), 404);

        return response()->file(Storage::disk('public')->path($path));
    })->name('incidents.photo');

    Route::get('/map', function () {
        $incidents = IncidentReport::orderByDesc('created_at')->get();

        return view('modules.map', compact('incidents'));
    })->name('map.index');

    Route::post('/logout', [UserController::class, 'webLogout']);
});

/*
|--------------------------------------------------------------------------
| Admin Only
|--------------------------------------------------------------------------
*/

Route::middleware(['auth.session', 'admin.only'])->group(function () {

    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);
    Route::patch('/users/{user}/status', [UserController::class, 'updateStatus']);

    Route::post('/users/{user}/approve', [UserController::class, 'approveUser'])
        ->name('users.approve');

    Route::get('/verification', function () {

        $pendingResidents = User::where('role', 'resident')
            ->where('account_status', 'pending')
            ->orderByDesc('created_at')
            ->get();

        return view('modules.verification', compact('pendingResidents'));

    });

    Route::get('/verification/document/{user}/{type}', function (User $user, string $type) {

        $paths = [
            'selfie'   => $user->selfie_path,
            'id-front' => $user->valid_id_front_path,
            'id-back'  => $user->valid_id_back_path,
        ];

        abort_unless(array_key_exists($type, $paths) && $paths[$type], 404);
        abort_unless(Storage::disk('public')->exists($paths[$type]), 404);

        return response()->file(Storage::disk('public')->path($paths[$type]));

    })->name('verification.document');

    Route::post('/verification/{user}/approve', [UserController::class, 'approveResident'])
        ->name('verification.approve');

    Route::post('/verification/{user}/reject', [UserController::class, 'rejectResident'])
        ->name('verification.reject');

    Route::get('/analytics', function () {
        return view('modules.analytics');
    });

});