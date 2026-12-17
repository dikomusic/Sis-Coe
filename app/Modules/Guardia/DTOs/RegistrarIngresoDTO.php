<?php

namespace App\Modules\Guardia\DTOs;

use App\Modules\Guardia\Support\GuardiaCatalogos;

class RegistrarIngresoDTO
{
    public function __construct(
        public bool $conVehiculo,
        public ?string $placa,
        public string $conductor,
        public string $grado,
        public string $categoria,
        public string $tipoVehiculo,
        public string $destino,
        public ?string $telefono = null,
        public ?string $carnetCi = null,
        public ?int $personaId = null,
        public ?string $observaciones = null,
        public ?int $usuarioIngresoId = null,
    ) {}

    public static function fromRequest(array $data, ?int $usuarioId = null): self
    {
        $conVehiculo = (bool) ($data['con_vehiculo'] ?? true);
        $tipoVehiculo = trim((string) ($data['tipo_vehiculo'] ?? ''));

        if ($tipoVehiculo === 'Peatonal') {
            $conVehiculo = false;
        }

        $placaLimpia = !empty($data['placa']) ? strtoupper(trim((string) $data['placa'])) : null;

        return new self(
            conVehiculo: $conVehiculo,
            placa: $conVehiculo ? $placaLimpia : null,
            conductor: trim((string) $data['conductor']),
            grado: GuardiaCatalogos::normalizarGrado($data['grado'] ?? 'Civil'),
            categoria: trim((string) $data['categoria']),
            tipoVehiculo: $conVehiculo ? ($tipoVehiculo !== '' ? $tipoVehiculo : 'Automóvil') : 'Peatonal',
            destino: trim((string) $data['destino']),
            telefono: !empty($data['telefono']) ? trim((string) $data['telefono']) : null,
            carnetCi: !empty($data['carnet_ci']) ? trim((string) $data['carnet_ci']) : null,
            personaId: !empty($data['persona_id']) ? (int) $data['persona_id'] : null,
            observaciones: !empty($data['observaciones']) ? trim((string) $data['observaciones']) : null,
            usuarioIngresoId: $usuarioId,
        );
    }
}
