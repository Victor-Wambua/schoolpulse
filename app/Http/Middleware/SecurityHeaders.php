<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $r = $next($request);
        $r->headers->set('X-Content-Type-Options', 'nosniff');
        $r->headers->set('X-Frame-Options', 'DENY');
        $r->headers->set('Referrer-Policy', 'no-referrer');
        $r->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        // Vite dev server (hot reload) is only used locally; production CSP is strict same-origin.
        $dev = file_exists(public_path('hot')) ? ' http://localhost:4441 ws://localhost:4441 http://[::1]:4441 ws://[::1]:4441' : '';
        $r->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self'{$dev}; style-src 'self' 'unsafe-inline'{$dev}; img-src 'self' data:; connect-src 'self'{$dev}; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
        if ($request->user()) {
            $r->headers->set('Cache-Control', 'no-store, private');
        }

        return $r;
    }
}
