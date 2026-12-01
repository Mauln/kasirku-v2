<?php

declare(strict_types=1);

use App\Http\Middleware\AdminRoleMiddleware;
use App\Http\Middleware\AuditLogMiddleware;
use App\Http\Middleware\EnsureAdminMfaMiddleware;
use App\Http\Middleware\EnsureOnboardedMiddleware;
use App\Http\Middleware\MerchantRoleMiddleware;
use App\Http\Middleware\PartialResponseMiddleware;
use App\Http\Middleware\ResolveTenantMiddleware;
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
            'tenant' => ResolveTenantMiddleware::class,
            'role' => MerchantRoleMiddleware::class,
            'admin.role' => AdminRoleMiddleware::class,
            'mfa' => EnsureAdminMfaMiddleware::class,
            'audit' => AuditLogMiddleware::class,
            'partial' => PartialResponseMiddleware::class,
            'onboarded' => EnsureOnboardedMiddleware::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request): string {
            if ($request->is('admin') || $request->is('admin/*')) {
                return '/admin/login';
            }

            return '/login';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
