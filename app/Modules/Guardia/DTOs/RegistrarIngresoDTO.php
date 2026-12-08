<?php

namespace App\Modules\Guardia\DTOs;

class RegistrarIngresoDTO
{
    public function __construct(
        public string $placa,
        public string $conductor,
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
        return new self(
            placa: strtoupper(trim((string) $data['placa'])),
            conductor: trim((string) $data['conductor']),
            categoria: trim((string) $data['categoria']),
            tipoVehiculo: trim((string) $data['tipo_vehiculo']),
            destino: trim((string) $data['destino']),
            telefono: !empty($data['telefono']) ? trim((string) $data['telefono']) : null,
            carnetCi: !empty($data['carnet_ci']) ? trim((string) $data['carnet_ci']) : null,
            personaId: !empty($data['persona_id']) ? (int) $data['persona_id'] : null,
            observaciones: !empty($data['observaciones']) ? trim((string) $data['observaciones']) : null,
            usuarioIngresoId: $usuarioId,
        );
    }
}
