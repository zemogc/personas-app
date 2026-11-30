<?php

use App\Http\Middleware\RechazarTextoNoUtf8;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));

        // Límite de 60 peticiones por minuto definido en AppServiceProvider.
        $middleware->throttleApi();

        // Texto con bytes que no son UTF-8: error de validación en vez de un 500 de MySQL.
        $middleware->web(append: RechazarTextoNoUtf8::class);

        // Al cambiar o restablecer la contraseña se cierran las demás sesiones abiertas
        // (otro navegador, un equipo prestado): sin esto seguían entrando con la clave vieja.
        $middleware->authenticateSessions();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
