<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// The caller is the Bearer token's owner, or (only while the legacy switch is on) the `user_id`
// an older app build sends. `api.user:guest-legacy` also lets old builds call without any user.
class ResolveApiUser
{
    public function handle(Request $request, Closure $next, ?string $option = null)
    {
        $user = null;

        if ($request->bearerToken() !== null) {
            $user = Auth::guard('sanctum')->user();

            if (! $user) {
                return $this->reject('Your session has ended. Please sign in again.');
            }
        } elseif (config('services.api.allow_legacy_user_id')) {
            $request->attributes->set('legacy_client', true);
            $user = $request->filled('user_id') ? User::find((int) $request->input('user_id')) : null;

            if (! $user && $option !== 'guest-legacy') {
                return $this->reject('Please sign in to continue.');
            }
        } else {
            return $this->reject('Please sign in to continue.');
        }

        if ($user && $user->account_status !== 'active') {
            return $this->reject('Your account is inactive or suspended. Contact admin.');
        }

        if ($user) {
            $request->setUserResolver(fn () => $user);
        }

        return $next($request);
    }

    private function reject(string $message)
    {
        return response()->json(['message' => $message], 401);
    }
}
