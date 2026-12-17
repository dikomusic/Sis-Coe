<?php

namespace App\Modules\Guardia\Repositories;

use App\Models\GuardiaNovedad;
use App\Modules\Guardia\Contracts\NovedadRepositoryInterface;
use App\Shared\Repositories\BaseEloquentRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class EloquentNovedadRepository extends BaseEloquentRepository implements NovedadRepositoryInterface
{
    protected function getModel(): Model
    {
        return new GuardiaNovedad();
    }

    public function getRecientes(int $limit = 3): Collection
    {
        return GuardiaNovedad::orderByDesc('fecha_registro')
            ->limit($limit)
            ->get();
    }

    public function listarConFiltros(array $filtros = []): Collection
    {
        $query = GuardiaNovedad::query();

        if (!empty($filtros['fecha'])) {
            $query->whereDate('fecha_registro', $filtros['fecha']);
        }

        if (!empty($filtros['tipo']) && $filtros['tipo'] !== 'Todos') {
            $query->where('tipo', $filtros['tipo']);
        }

        if (!empty($filtros['responsable']) && $filtros['responsable'] !== 'Todos') {
            $query->where('responsable', $filtros['responsable']);
        }

        return $query->orderByDesc('fecha_registro')->get();
    }

    public function getDelDia(): Collection
    {
        return GuardiaNovedad::whereDate('fecha_registro', now()->toDateString())
            ->orderByDesc('fecha_registro')
            ->get();
    }
}
