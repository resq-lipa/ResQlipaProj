<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;

Route::get('/', function () {
    return view('auth.login');
});

Route::get('/dashboard', function () {
    return view('modules.dashboard');
});

Route::get('/users', [UserController::class, 'index']);

Route::get('/verification', function () {
    return view('modules.verification');
});

Route::get('/incidents', function () {
    return view('modules.incidents');
});

Route::get('/analytics', function () {
    return view('modules.analytics');
});

Route::post('/users', [UserController::class, 'store']);

Route::put('/users/{user}', [UserController::class, 'update']);

Route::delete('/users/{user}', [UserController::class, 'destroy']);
Route::post('/login', [UserController::class, 'apiLogin']);
Route::get('/login', [UserController::class, 'loginPage']);
Route::post('/login', [UserController::class, 'webLogin']);
Route::post('/logout', [UserController::class, 'webLogout']);
Route::post('/users/{user}/approve', [UserController::class, 'approveUser'])->name('users.approve');