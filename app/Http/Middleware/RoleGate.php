<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleGate
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        abort_unless($request->user() && $request->user()->isRole(...$roles), 403);

        return $next($request);
    }
}
