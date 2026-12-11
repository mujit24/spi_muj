<?php

use App\Http\Middleware\SpiRole;
use App\Http\Middleware\WajibGantiPassword;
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
        $middleware->alias(['spi.role' => SpiRole::class]);
        // masuk dengan password standar → wajib buat password baru sebelum membuka halaman lain
        $middleware->web(append: [WajibGantiPassword::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
        // percaya header X-Forwarded-* dari tunnel/proxy (VS Code port forwarding, cloudflared, ngrok)
        // agar link, CSS/JS, dan redirect memakai https & domain publik, bukan http://localhost
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
