<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('partials.pagination');

        // Exportar, sortear, estaciones, actividad y usuarios: solo administradores.
        Gate::define('admin', fn (User $user) => $user->isAdmin());

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Formulario público: frena robots y cargas masivas desde una misma conexión.
        RateLimiter::for('participar', fn (Request $request) => [
            Limit::perMinute(6)->by('min:'.$request->ip()),
            Limit::perDay(60)->by('day:'.$request->ip()),
        ]);

        // Ingreso al panel y confirmación del sorteo: 5 intentos por minuto.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(20)->by($request->ip()),
        ]);
    }
}
