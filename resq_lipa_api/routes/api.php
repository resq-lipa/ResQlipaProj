<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Api\IncidentReportController;

Route::post('/login',    [UserController::class, 'apiLogin']);
Route::post('/register', [UserController::class, 'apiRegister']);

Route::prefix('incident-reports')->group(function () {
    Route::post('/',    [IncidentReportController::class, 'store']);
    Route::get('/',     [IncidentReportController::class, 'index']);
    Route::get('/{id}', [IncidentReportController::class, 'show']);
});
Route::post('/register/init',       [UserController::class, 'apiRegisterInit']);
Route::post('/register/verify-otp', [UserController::class, 'apiVerifyOtp']);
Route::post('/register/resend-otp', [UserController::class, 'apiResendOtp']);
Route::post('/profile/password/send-otp',   [UserController::class, 'apiSendPasswordChangeOtp']);
Route::post('/profile/password/verify-otp', [UserController::class, 'apiVerifyPasswordChangeOtp']);
Route::post('/profile/photo', [UserController::class, 'apiUpdateProfilePhoto']);