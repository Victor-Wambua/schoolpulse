<?php

use App\Http\Middleware\RequireMfa;
use App\Http\Middleware\RoleGate;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SessionPolicy;
use App\Http\Middleware\SetTenant;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SecurityHeaders::class]);
        $middleware->alias(['role' => RoleGate::class, 'tenant' => SetTenant::class, 'session.policy' => SessionPolicy::class, 'mfa' => RequireMfa::class]);
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: SetTenant::class);
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: SessionPolicy::class);
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: RequireMfa::class);
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: RoleGate::class);
        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
