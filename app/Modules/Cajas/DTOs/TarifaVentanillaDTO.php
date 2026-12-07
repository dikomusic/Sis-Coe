<?php

namespace App\Modules\Cajas\DTOs;

readonly class TarifaVentanillaDTO
{
    public function __construct(
        public int $id,
        public string $nombre,
        public string $modalidadNombre,
        public int $cantidadClases,
        public bool $esSabado,
        public float $costo,
        public int $modalidadId,
        public ?int $disciplinaId,
        public string $tipoPersona,
    ) {}

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'modalidad_nombre' => $this->modalidadNombre,
            'cantidad_clases' => $this->cantidadClases,
            'es_sabado' => $this->esSabado,
            'costo' => $this->costo,
            'modalidad_id' => $this->modalidadId,
            'disciplina_id' => $this->disciplinaId,
            'tipo_persona' => $this->tipoPersona,
        ];
    }
}
