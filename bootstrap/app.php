<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Endpoint deploy (dipanggil GitHub Actions) sengaja di luar grup "web": tanpa sesi, cookie,
            // CSRF, atau cache, karena pada deploy pertama tabel sessions/cache belum ada.
            // Dilindungi token (hash_equals) dan membalas 404 bila token salah/kosong.
            \Illuminate\Support\Facades\Route::post('/_ops/deploy', [\App\Http\Controllers\OpsController::class, 'deploy'])
                ->name('ops.deploy');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => \App\Http\Middleware\EnsureRole::class]);
        $middleware->redirectUsersTo(fn (Request $request) => \App\Http\Controllers\LoginController::homeFor($request->user()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Klik ganda pada "Keluar": kiriman kedua datang setelah sesinya berakhir. Tujuannya tetap halaman masuk.
        $exceptions->render(fn (HttpExceptionInterface $e, Request $request) => $e->getStatusCode() === 419
            && ! $request->expectsJson() && $request->is('keluar', 'panel/logout') ? redirect()->route('login') : null);
    })->create();
