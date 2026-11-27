<?php

namespace App\Http\Middleware;

use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;

/** Binds the authenticated user's school as the tenant before route-model binding runs. */
class SetTenant
{
    public function handle(Request $request, Closure $next)
    {
        Tenant::set($request->user()?->school_id);
        try {
            return $next($request);
        } finally {
            Tenant::set(null);
        }
    }
}
