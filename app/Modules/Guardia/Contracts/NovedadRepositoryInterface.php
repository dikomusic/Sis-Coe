<?php

namespace App\Modules\Guardia\Contracts;

use App\Shared\Contracts\BaseRepositoryInterface;
use Illuminate\Support\Collection;

interface NovedadRepositoryInterface extends BaseRepositoryInterface
{
    public function getRecientes(int $limit = 3): Collection;
    public function listarConFiltros(array $filtros = []): Collection;
    public function getDelDia(): Collection;
}
