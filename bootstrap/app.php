<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->respond(function (Response $response, \Throwable $exception, Request $request) {
            if ($response->getStatusCode() === 419 || $exception instanceof TokenMismatchException) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Sesi halaman telah kedaluwarsa. Silakan muat ulang halaman.',
                    ], 419);
                }

                if ($request->is('logout')) {
                    return redirect()->route('login');
                }

                $target = $request->is('login') ? redirect()->route('login') : redirect()->back();

                return $target
                    ->withInput($request->except(['password', '_token']))
                    ->withErrors([
                        'username' => 'Sesi halaman telah kedaluwarsa karena terlalu lama terbuka atau berpindah tab. Silakan masuk kembali.',
                    ]);
            }

            return $response;
        });
    })->create();
