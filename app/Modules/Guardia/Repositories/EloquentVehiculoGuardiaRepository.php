<?php

namespace App\Modules\Guardia\Repositories;

use App\Models\GuardiaVehiculo;
use App\Modules\Guardia\Contracts\VehiculoGuardiaRepositoryInterface;
use App\Shared\Repositories\BaseEloquentRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class EloquentVehiculoGuardiaRepository extends BaseEloquentRepository implements VehiculoGuardiaRepositoryInterface
{
    protected function getModel(): Model
    {
        return new GuardiaVehiculo();
    }

    public function listarConFiltro(?string $query = null): Collection
    {
        $builder = GuardiaVehiculo::where('activo', true);

        if ($query && trim($query) !== '') {
            $texto = trim($query);
            $builder->where(function ($sub) use ($texto) {
                $sub->where('placa', 'ilike', "%{$texto}%")
                    ->orWhere('marca', 'ilike', "%{$texto}%")
                    ->orWhere('modelo', 'ilike', "%{$texto}%")
                    ->orWhere('propietario_vigente', 'ilike', "%{$texto}%");
            });
        }

        return $builder->orderBy('placa')->get();
    }

    public function buscarPorPlacaNormalizada(string $clavePlaca, ?int $excluirId = null): ?GuardiaVehiculo
    {
        $query = GuardiaVehiculo::whereRaw("REGEXP_REPLACE(UPPER(placa), '[^A-Z0-9]', '', 'g') = ?", [$clavePlaca]);

        if ($excluirId !== null) {
            $query->where('id', '!=', $excluirId);
        }

        return $query->first();
    }

    public function getPlacasActivas(): array
    {
        return GuardiaVehiculo::where('activo', true)
            ->orderBy('placa')
            ->pluck('placa')
            ->all();
    }
}
