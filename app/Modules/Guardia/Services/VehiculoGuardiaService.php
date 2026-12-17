<?php

namespace App\Modules\Guardia\Services;

use App\Models\GuardiaVehiculo;
use App\Modules\Guardia\Contracts\VehiculoGuardiaRepositoryInterface;
use App\Modules\Guardia\DTOs\GuardarVehiculoDTO;
use Exception;
use Illuminate\Support\Collection;

class VehiculoGuardiaService
{
    public function __construct(
        protected VehiculoGuardiaRepositoryInterface $vehiculoRepo
    ) {}

    public function listar(?string $query = null): Collection
    {
        return $this->vehiculoRepo->listarConFiltro($query);
    }

    public function registrar(GuardarVehiculoDTO $dto): GuardiaVehiculo
    {
        $clave = GuardiaVehiculo::clavePlaca($dto->placa);
        if ($this->vehiculoRepo->buscarPorPlacaNormalizada($clave)) {
            throw new Exception("La placa {$dto->placa} ya está registrada.");
        }

        $historialConductores = collect($dto->conductoresAutorizados)
            ->map(fn (string $nombre) => "{$nombre} · autorizado")
            ->values()
            ->all();

        return $this->vehiculoRepo->create([
            'placa' => $dto->placa,
            'tipo' => $dto->tipo,
            'marca' => $dto->marca,
            'modelo' => $dto->modelo,
            'color' => $dto->color,
            'propietario_vigente' => $dto->propietarioVigente,
            'telefono' => $dto->telefono,
            'grado' => $dto->grado,
            'conductores_autorizados' => $dto->conductoresAutorizados,
            'historial_propietarios' => ["{$dto->propietarioVigente} · propietario vigente"],
            'historial_conductores' => $historialConductores,
            'activo' => true,
        ]);
    }

    public function actualizar(int $id, GuardarVehiculoDTO $dto): GuardiaVehiculo
    {
        /** @var GuardiaVehiculo|null $actual */
        $actual = $this->vehiculoRepo->find($id);
        if (!$actual) {
            throw new Exception('Vehículo no encontrado.');
        }

        $clave = GuardiaVehiculo::clavePlaca($dto->placa);
        if ($this->vehiculoRepo->buscarPorPlacaNormalizada($clave, $id)) {
            throw new Exception("La placa {$dto->placa} ya está registrada en otro vehículo.");
        }

        $historialPropietarios = $actual->historial_propietarios ?? [];
        if (mb_strtolower($actual->propietario_vigente) !== mb_strtolower($dto->propietarioVigente)) {
            array_unshift(
                $historialPropietarios,
                "{$dto->propietarioVigente} · propietario vigente",
                "{$actual->propietario_vigente} · propietario anterior"
            );
        }

        $nuevosConductoresHist = collect($dto->conductoresAutorizados)
            ->map(fn (string $nombre) => "{$nombre} · autorizado")
            ->all();

        $historialConductores = collect(array_merge($nuevosConductoresHist, $actual->historial_conductores ?? []))
            ->unique()
            ->values()
            ->all();

        return $this->vehiculoRepo->update($id, [
            'placa' => $dto->placa,
            'tipo' => $dto->tipo,
            'marca' => $dto->marca,
            'modelo' => $dto->modelo,
            'color' => $dto->color,
            'propietario_vigente' => $dto->propietarioVigente,
            'telefono' => $dto->telefono,
            'grado' => $dto->grado,
            'conductores_autorizados' => $dto->conductoresAutorizados,
            'historial_propietarios' => $historialPropietarios,
            'historial_conductores' => $historialConductores,
        ]);
    }
}
