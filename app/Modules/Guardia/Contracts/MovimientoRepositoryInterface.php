<?php

namespace App\Modules\Guardia\Contracts;

use App\Models\GuardiaMovimiento;
use App\Shared\Contracts\BaseRepositoryInterface;
use Illuminate\Support\Collection;

interface MovimientoRepositoryInterface extends BaseRepositoryInterface
{
    public function getVehiculosDentro(array $filtros = []): Collection;
    public function contarVehiculosDentro(): int;
    public function contarEnSitioTotal(): int;
    public function getMovimientosParaPanel(string $dia, ?string $q = null): Collection;
    public function buscarAbiertoPorPlacaNormalizada(string $clavePlaca): ?GuardiaMovimiento;
    public function getHistorialFiltrado(array $filtros = []): Collection;
    public function getMetricasHoy(): array;
    public function getUltimosMovimientos(int $limit = 5): Collection;
    public function getMovimientosDelDia(): array;
}
