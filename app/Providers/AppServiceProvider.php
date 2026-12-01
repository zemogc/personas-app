<?php

namespace App\Providers;

use App\Models\User;
use App\Rules\ContrasenaBcrypt;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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

        // Registro, cambio y restablecimiento de contraseña usan Password::defaults().
        Password::defaults(fn () => Password::min(8)->rules([new ContrasenaBcrypt]));

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
