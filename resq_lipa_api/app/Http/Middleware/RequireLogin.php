<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

class RequireLogin
{
    public function handle(Request $request, Closure $next)
    {
        if (!session()->has('user_id')) {
            return redirect('/login');
        }

        // Re-checked on every page: an account that was deactivated, deleted or
        // turned into a resident while signed in loses access straight away.
        $user = User::find(session('user_id'));

        if (! $user || $user->account_status !== 'active' || ! in_array($user->role, ['admin', 'official'], true)) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->withErrors([
                'login' => 'Your session has ended because your account is no longer active. Contact the administrator.',
            ]);
        }

        // Keep the role and name shown in the portal in step with the account.
        session(['user_role' => $user->role, 'user_name' => $user->full_name]);

        $response = $next($request);

        // Portal pages must not be kept by the browser: after logging out,
        // Back would otherwise show them again from its cache.
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}
