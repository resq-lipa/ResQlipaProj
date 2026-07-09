<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminOnly
{
    public function handle(Request $request, Closure $next)
    {
        if (session('user_role') !== 'admin') {
            return redirect('/dashboard')
                ->with('error', 'You are not authorized to access that page.');
        }

        return $next($request);
    }
}