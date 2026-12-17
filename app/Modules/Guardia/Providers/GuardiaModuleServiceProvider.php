<?php

namespace App\Modules\Guardia\Providers;

use App\Modules\Guardia\Contracts\MovimientoRepositoryInterface;
use App\Modules\Guardia\Contracts\NovedadRepositoryInterface;
use App\Modules\Guardia\Contracts\TurnoRelevoRepositoryInterface;
use App\Modules\Guardia\Contracts\VehiculoGuardiaRepositoryInterface;
use App\Modules\Guardia\Repositories\EloquentMovimientoRepository;
use App\Modules\Guardia\Repositories\EloquentNovedadRepository;
use App\Modules\Guardia\Repositories\EloquentTurnoRelevoRepository;
use App\Modules\Guardia\Repositories\EloquentVehiculoGuardiaRepository;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class GuardiaModuleServiceProvider extends ServiceProvider
{
    /**
     * Todos los bindings de contratos a implementaciones del módulo Guardia.
     */
    public array $bindings = [
        MovimientoRepositoryInterface::class => EloquentMovimientoRepository::class,
        VehiculoGuardiaRepositoryInterface::class => EloquentVehiculoGuardiaRepository::class,
        NovedadRepositoryInterface::class => EloquentNovedadRepository::class,
        TurnoRelevoRepositoryInterface::class => EloquentTurnoRelevoRepository::class,
    ];

    public function register(): void
    {
        // Bindings declarados arriba
    }

    public function boot(): void
    {
        if (is_dir(resource_path('views/guardia'))) {
            Blade::anonymousComponentPath(resource_path('views/guardia'), 'guardia');
        }
    }
}
