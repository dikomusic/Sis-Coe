<?php

namespace App\Modules\Guardia\Contracts;

use App\Models\GuardiaVehiculo;
use App\Shared\Contracts\BaseRepositoryInterface;
use Illuminate\Support\Collection;

interface VehiculoGuardiaRepositoryInterface extends BaseRepositoryInterface
{
    public function listarConFiltro(?string $query = null): Collection;
    public function buscarPorPlacaNormalizada(string $clavePlaca, ?int $excluirId = null): ?GuardiaVehiculo;
    public function getPlacasActivas(): array;
}
