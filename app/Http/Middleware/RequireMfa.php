<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Staff with access to student records must complete TOTP before using the app. */
class RequireMfa
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && $u->needsMfa() && ! $request->routeIs('mfa.*', 'logout', 'password.*')) {
            if (! $u->hasMfa()) {
                return redirect()->route('mfa.setup');
            }
            if (! $request->session()->get('mfa_ok')) {
                return redirect()->route('mfa.challenge');
            }
        }

        return $next($request);
    }
}
