<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Akun yang masuk dengan password standar (reset SPI) hanya boleh membuka halaman ganti password sampai password baru dibuat. */
class WajibGantiPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->wajib_ganti_password && ! $request->routeIs('password.edit', 'password.update', 'logout')) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Buat password baru terlebih dahulu.'], 403)
                : redirect()->route('password.edit');
        }

        return $next($request);
    }
}
