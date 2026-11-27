<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Deactivated users are signed out; idle sessions expire; forced password change is enforced. */
class SessionPolicy
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if (! $u) {
            return $next($request);
        }
        $idle = config('schoolpulse.idle_timeout_minutes') * 60;
        $last = $request->session()->get('last_activity');
        if (! $u->active || ($last && time() - $last > $idle)) {
            $why = $u->active ? 'Your session expired after a period of inactivity. Please sign in again.' : 'This account is not active.';
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => $why]);
        }
        $request->session()->put('last_activity', time());
        if ($u->must_change_password && ! $request->routeIs('password.*', 'logout')) {
            return redirect()->route('password.edit');
        }

        return $next($request);
    }
}
