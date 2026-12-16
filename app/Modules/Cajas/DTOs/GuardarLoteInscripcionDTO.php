<?php

namespace App\Modules\Cajas\DTOs;

readonly class GuardarLoteInscripcionDTO
{
    public function __construct(
        public array $items,
        public string $numeroFactura,
        public int $cajeroId,
    ) {}

    public static function fromValidated(array $data, int $cajeroId): self
    {
        return new self(
            items: $data['items'] ?? [],
            numeroFactura: mb_strtoupper(trim((string) ($data['numero_factura'] ?? '')), 'UTF-8'),
            cajeroId: $cajeroId,
        );
    }
}
