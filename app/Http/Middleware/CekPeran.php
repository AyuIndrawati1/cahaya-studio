<?php

namespace App\Http\Middleware;

use App\Http\Controllers\AuthController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekPeran
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $user = $request->user();

        if ($user && ! in_array($user->peran, $peran)) {
            // Arahkan ke halaman sesuai perannya sendiri, bukan halaman 403
            return redirect(AuthController::halamanAwal($user))
                ->with('gagal', "Kamu sedang masuk sebagai {$user->peran}. Keluar dulu jika ingin masuk dengan akun lain.");
        }

        return $next($request);
    }
}