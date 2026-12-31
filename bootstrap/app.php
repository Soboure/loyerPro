<?php

use App\Http\Middleware\ApplyTheme;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\SecurityHeaders;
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
        $middleware->validateCsrfTokens(except: ['webhooks/*']);
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [ApplyTheme::class]);
        $middleware->alias(['admin' => EnsureAdmin::class]);
        // Derrière Nginx ou Cloudflare Tunnel : HTTPS détecté via X-Forwarded-Proto.
        // Sur Laravel Cloud, le framework fait déjà confiance au répartiteur de charge.
        if (! laravel_cloud()) {
            $middleware->trustProxies(at: env('TRUSTED_PROXIES', '127.0.0.1,::1'));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
