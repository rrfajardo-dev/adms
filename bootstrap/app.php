<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [
            __DIR__.'/../routes/web.php',        // HR (existing) routes
            __DIR__.'/../routes/hr.php',         // HR: job positions and applicant management
            __DIR__.'/../routes/applicant.php',  // Applicant portal
        ],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            '2fa' => \App\Http\Middleware\EnsureTwoFactorVerified::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'applicant.2fa' => \App\Http\Middleware\EnsureApplicantTwoFactor::class,
            'applicant.active' => \App\Http\Middleware\EnsureApplicantIsActive::class,
            'audit-logs' => \App\Http\Middleware\EnsureAuditLogsEnabled::class,
        ]);

        // Each audience has its own login page. Applicant URLs all live under /applicant.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('applicant', 'applicant/*')
            ? route('applicant.login')
            : route('login'));

        $middleware->redirectUsersTo(fn (Request $request) => $request->is('applicant', 'applicant/*')
            ? route('applicant.dashboard')
            : route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
