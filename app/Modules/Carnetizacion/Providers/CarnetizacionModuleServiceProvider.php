<?php

namespace App\Modules\Carnetizacion\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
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
    }
}
