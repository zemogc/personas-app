<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Un único permiso para los cuatro catálogos: todos comparten las mismas reglas.
        Gate::define('gestionar-geografia', fn (User $user) => $user->esAdmin());

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Confirmar la contraseña, cambiarla y eliminar la cuenta la comprueban: sin límite,
        // quien tuviera una sesión abierta (un equipo compartido) podía adivinarla sin freno
        // y esquivar el límite de 5 intentos por minuto del login.
        RateLimiter::for('contrasena', function (Request $request) {
            [$bolsa, $campo] = match ($request->route()?->getName()) {
                'password.update' => ['updatePassword', 'current_password'],
                'profile.destroy' => ['userDeletion', 'password'],
                default => ['default', 'password'],
            };

            return Limit::perMinute(5)
                ->by($request->user()?->getAuthIdentifier() ?: $request->ip())
                ->response(fn (Request $request, array $headers) => back()->withErrors([
                    $campo => 'Demasiados intentos. Intenta de nuevo en '.$headers['Retry-After'].' segundos.',
                ], $bolsa));
        });
    }
}
