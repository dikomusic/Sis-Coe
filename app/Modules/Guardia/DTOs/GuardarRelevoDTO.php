<?php

namespace App\Modules\Guardia\DTOs;

class GuardarRelevoDTO
{
    public function __construct(
        public string $guardiaSaliente,
        public string $guardiaEntrante,
        public ?string $observaciones = null,
        public ?string $novedadesImportantes = null,
        public ?int $userId = null,
    ) {}

    public static function fromRequest(array $data, ?int $userId = null): self
    {
        return new self(
            guardiaSaliente: trim((string) $data['guardia_saliente']),
            guardiaEntrante: trim((string) $data['guardia_entrante']),
            observaciones: !empty($data['observaciones']) ? trim((string) $data['observaciones']) : null,
            novedadesImportantes: !empty($data['novedades_importantes'])
                ? trim((string) $data['novedades_importantes'])
                : null,
            userId: $userId,
        );
    }
}
