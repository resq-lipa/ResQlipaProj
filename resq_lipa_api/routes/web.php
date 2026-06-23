<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('auth.login');
});

Route::get('/dashboard', function () {
    return view('modules.dashboard');
});

Route::get('/users', function () {
    return view('modules.users');
});

Route::get('/verification', function () {
    return view('modules.verification');
});

Route::get('/incidents', function () {
    return view('modules.incidents');
});

Route::get('/analytics', function () {
    return view('modules.analytics');
});