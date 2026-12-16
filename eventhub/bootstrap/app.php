<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureOrganizationMember;
use App\Http\Middleware\EnsureOrganizationRole;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'superadmin' => EnsureSuperAdmin::class,
            'organization' => EnsureOrganizationMember::class,
            'org.role' => EnsureOrganizationRole::class,
        ]);

        $middleware->web(append: [SetLocale::class]);
        // ABA PayWay posts a server-to-server callback without a browser CSRF token.
        $middleware->validateCsrfTokens(except: ['payments/aba-payway/callback']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
