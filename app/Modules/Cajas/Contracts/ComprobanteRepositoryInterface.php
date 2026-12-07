<?php

namespace App\Modules\Cajas\Contracts;

use App\Models\ComprobantePago;
use App\Modules\Cajas\DTOs\FiltroHistorialDTO;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ComprobanteRepositoryInterface
{
    public function paginarComprobantes(FiltroHistorialDTO $filtro, int $perPage = 15): LengthAwarePaginator;

    public function paginarInscripciones(FiltroHistorialDTO $filtro, int $perPage = 15): LengthAwarePaginator;

    public function calcularResumenFinanciero(FiltroHistorialDTO $filtro): array;

    public function findConDetalles(int $id): ?ComprobantePago;
}
