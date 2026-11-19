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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'peran' => \App\Http\Middleware\CekPeran::class,
        ]);

        // Belum login: admin/fotografer diarahkan ke /admin/masuk, pelanggan ke /masuk
        $middleware->redirectGuestsTo(fn ($request) =>
            $request->is('admin*') || $request->is('fotografer*')
                ? route('admin.masuk')
                : route('masuk')
        );

        // Sudah login tapi membuka halaman masuk: arahkan ke halaman awal perannya
        $middleware->redirectUsersTo(fn () =>
            \App\Http\Controllers\AuthController::halamanAwal(auth()->user())
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Halaman kedaluwarsa (419): kembali ke formulir dengan pesan
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) {
            if ($e->getStatusCode() === 419) {
                return redirect()->back()
                    ->withInput($request->except('password', '_token'))
                    ->withErrors(['email' => 'Halaman sudah kedaluwarsa. Silakan coba lagi.']);
            }
        });
    })->create();