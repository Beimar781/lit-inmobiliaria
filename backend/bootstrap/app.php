<?php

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
    // Autorización de los canales privados del panel de indicadores (CU33): POST /broadcasting/auth.
    ->withBroadcasting(__DIR__.'/../routes/channels.php', ['middleware' => ['web', 'auth']])
    ->withMiddleware(function (Middleware $middleware): void {
        // Railway entrega el tráfico por un proxy HTTPS: se confía en él para generar URLs https y ver la IP real.
        $middleware->trustProxies(at: '*');

        // El webhook de Stripe lo llama el servidor de Stripe (sin sesión ni token): su seguridad es la firma del mensaje.
        $middleware->validateCsrfTokens(except: ['stripe/webhook']);

        // X-Content-Type-Options, X-Frame-Options y Referrer-Policy en todas las respuestas web.
        $middleware->web(prepend: [\App\Http\Middleware\CabecerasDeSeguridad::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
