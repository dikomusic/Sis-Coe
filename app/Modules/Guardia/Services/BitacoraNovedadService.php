<?php

namespace App\Modules\Guardia\Services;

use App\Models\GuardiaNovedad;
use App\Modules\Guardia\Contracts\NovedadRepositoryInterface;
use App\Modules\Guardia\DTOs\GuardarNovedadDTO;
use Illuminate\Support\Collection;

class BitacoraNovedadService
{
    public function __construct(
        protected NovedadRepositoryInterface $novedadRepo
    ) {}

    public function listar(array $filtros = []): Collection
    {
        return $this->novedadRepo->listarConFiltros($filtros);
    }

    public function registrar(GuardarNovedadDTO $dto): GuardiaNovedad
    {
        return $this->novedadRepo->create([
            'user_id' => $dto->userId,
            'tipo' => $dto->tipo,
            'descripcion' => $dto->descripcion,
            'responsable' => $dto->responsable,
            'vehiculo_placa' => $dto->vehiculoPlaca,
            'observaciones_adicionales' => $dto->observacionesAdicionales,
            'fecha_registro' => now(),
        ]);
    }
}
