<?php

use App\Exceptions\ErpException;
use App\Http\Middleware\EnsureErpSession;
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
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'erp.session' => EnsureErpSession::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Kegagalan komunikasi dengan ERP HPY ditampilkan sebagai pesan
        // yang dapat dimengerti pengguna, bukan galat teknis.
        $exceptions->render(function (ErpException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], $e->status ?? 500);
            }

            return back()->withInput()->with('error', $e->getMessage());
        });
    })->create();
