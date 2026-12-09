<?php

namespace App\Modules\Guardia\DTOs;

class GuardarVehiculoDTO
{
    public function __construct(
        public string $placa,
        public string $tipo,
        public string $marca,
        public string $modelo,
        public string $color,
        public string $propietarioVigente,
        public ?string $telefono = null,
        public string $grado = 'Civil',
        public array $conductoresAutorizados = [],
    ) {}

    public static function fromRequest(array $data): self
    {
        $conductores = collect(explode(',', (string) ($data['conductores'] ?? '')))
            ->map(fn ($item) => trim($item))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return new self(
            placa: strtoupper(trim((string) $data['placa'])),
            tipo: trim((string) $data['tipo']),
            marca: trim((string) $data['marca']),
            modelo: trim((string) $data['modelo']),
            color: trim((string) $data['color']),
            propietarioVigente: trim((string) $data['propietario_vigente']),
            telefono: !empty($data['telefono']) ? trim((string) $data['telefono']) : null,
            grado: !empty($data['grado']) ? trim((string) $data['grado']) : 'Civil',
            conductoresAutorizados: $conductores,
        );
    }
}
