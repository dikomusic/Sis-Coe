<?php

namespace App\Modules\Carnetizacion\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class CarnetizacionModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('carnetizacion-editar', fn (User $user) => $user->isAdmin() || $user->isUsuario());
        Gate::define('carnetizacion-administrar', fn (User $user) => $user->isAdmin());

        View::composer('carnetizacion.layouts.app', function ($view) {
            $user = auth()->user();
            if (! $user) {
                return;
            }

            $item = fn (string $texto, string $ruta, string $patron) => [
                'texto' => $texto,
                'url' => Route::has($ruta) ? route($ruta) : '#',
                'activo' => request()->routeIs($patron),
                'insignia' => null,
            ];

            $menu = [
                $item('Inicio', 'carnetizacion.inicio', 'carnetizacion.inicio'),
                $item('Socios y beneficiarios', 'carnetizacion.socios.index', 'carnetizacion.socios.*|carnetizacion.beneficiarios.*|carnetizacion.documentos.*'),
            ];

            if ($user->can('carnetizacion-editar')) {
                $menu[] = $item('Credenciales', 'carnetizacion.credenciales.index', 'carnetizacion.credenciales.*');
            }

            if ($user->can('carnetizacion-administrar')) {
                $menu[] = $item('Usuarios', 'carnetizacion.usuarios.index', 'carnetizacion.usuarios.*');
            }

            $view->with('menu', $menu);
        });
    }
}
