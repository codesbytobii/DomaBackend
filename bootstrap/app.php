<?php

use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\IdentifyTenant;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Every /api response is JSON, even framework errors.
        $middleware->api(append: [ForceJsonResponse::class]);

        $middleware->alias([
            'tenant' => IdentifyTenant::class,
            'role' => EnsureRole::class,
            'module' => EnsureModuleEnabled::class,
        ]);

        // SECURITY-CRITICAL ORDERING:
        // The tenant must be pinned BEFORE route-model binding runs, so that
        // implicit bindings (/students/{student}, /invoices/{invoice}, …) resolve
        // through the global TenantScope and a cross-tenant id 404s instead of
        // leaking. We therefore force IdentifyTenant to sit immediately after
        // Authenticate and before SubstituteBindings.
        $middleware->priority([
            \Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests::class,
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \Illuminate\Auth\Middleware\Authenticate::class,
            \Illuminate\Session\Middleware\AuthenticateSession::class,
            \App\Http\Middleware\IdentifyTenant::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \Illuminate\Auth\Middleware\Authorize::class,
            \Illuminate\Routing\Middleware\ThrottleRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // ForceJsonResponse already makes errors return JSON.
    })->create();