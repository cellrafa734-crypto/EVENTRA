<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([__DIR__.'/../app/Console/Commands'])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
            'active.user' => \App\Http\Middleware\EnsureActiveUser::class,
            'campus.approved' => \App\Http\Middleware\EnsureCampusApproved::class,
        ]);

        $trustedProxies = config('eventra.trusted_proxies', []);
        if (in_array('*', $trustedProxies, true)) {
            throw new \InvalidArgumentException('TRUSTED_PROXIES must list explicit proxy IPs or CIDRs; wildcard trust is disabled.');
        }
        if ($trustedProxies !== []) {
            $middleware->trustProxies(at: $trustedProxies);
        }
        $middleware->web(append: [\App\Http\Middleware\SyncEventStatus::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
