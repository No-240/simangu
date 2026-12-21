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
    ->withMiddleware(function (Middleware $middleware) {
        // Tamu diarahkan ke halaman login sesuai area yang dibuka
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*') ? '/admin' : '/login');

        // User yang sudah login diarahkan berdasarkan role
        $middleware->redirectUsersTo(fn (Request $request) => match ($request->user()?->role) {
            'admin' => '/admin/inventory',
            'staff' => '/staff/inventory',
            'owner' => '/owner/inventory',
            default => '/login',
        });

        // Alias middleware role
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);

        // Akun nonaktif otomatis dikeluarkan di semua halaman
        $middleware->appendToGroup('web', \App\Http\Middleware\CheckUserStatus::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();