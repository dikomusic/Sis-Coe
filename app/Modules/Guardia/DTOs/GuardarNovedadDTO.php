<?php

namespace App\Modules\Guardia\DTOs;

use Illuminate\Http\UploadedFile;

class GuardarNovedadDTO
{
    public function __construct(
        public string $tipo,
        public string $descripcion,
        public string $responsable,
        public ?string $vehiculoPlaca = null,
        public ?string $observacionesAdicionales = null,
        public ?string $fotoComprimida = null,
        public ?UploadedFile $fotoArchivo = null,
        public ?int $userId = null,
    ) {}

    public static function fromRequest(array $data, ?int $userId = null, ?UploadedFile $fotoArchivo = null): self
    {
        return new self(
            tipo: trim((string) $data['tipo']),
            descripcion: trim((string) $data['descripcion']),
            responsable: trim((string) $data['responsable']),
            vehiculoPlaca: !empty($data['vehiculo_placa']) ? strtoupper(trim((string) $data['vehiculo_placa'])) : null,
            observacionesAdicionales: !empty($data['observaciones_adicionales'])
                ? trim((string) $data['observaciones_adicionales'])
                : null,
            fotoComprimida: !empty($data['foto_comprimida']) ? trim((string) $data['foto_comprimida']) : null,
            fotoArchivo: $fotoArchivo,
            userId: $userId,
        );
    }
}
