<?php

namespace App\Modules\Cajas\DTOs;

readonly class ClienteVentanillaDTO
{
    public function __construct(
        public int $id,
        public string $nombreCompleto,
        public string $ci,
        public string $tipoPersona,
        public ?string $grado,
        public ?string $telefono,
        public bool $esSocio,
        public bool $esBeneficiario,
        public bool $estaActivo,
        public bool $tarjetaActiva,
        public ?string $tarjetaCodigo,
        public ?int $tarjetaId,
        public ?string $tarjetaUrl,
        public ?string $tarjetaVence,
        public int $diasRestantes,
        public ?string $ultimaDisciplina,
        public ?array $ultimoCurso,
        public array $cursosActivos,
        public string $nombres = '',
        public string $paterno = '',
        public string $materno = '',
        public string $ciRaw = '',
    ) {}

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nombre_completo' => $this->nombreCompleto,
            'nombres' => $this->nombres,
            'paterno' => $this->paterno,
            'materno' => $this->materno,
            'ci' => $this->ci,
            'ci_raw' => $this->ciRaw,
            'tipo_persona' => $this->tipoPersona,
            'grado' => $this->grado,
            'telefono' => $this->telefono,
            'es_socio' => $this->esSocio,
            'es_beneficiario' => $this->esBeneficiario,
            'esta_activo' => $this->estaActivo,
            'tarjeta_activa' => $this->tarjetaActiva,
            'tarjeta_codigo' => $this->tarjetaCodigo,
            'tarjeta_id' => $this->tarjetaId,
            'tarjeta_url' => $this->tarjetaUrl,
            'tarjeta_vence' => $this->tarjetaVence,
            'dias_restantes' => $this->diasRestantes,
            'ultima_disciplina' => $this->ultimaDisciplina,
            'ultimo_curso' => $this->ultimoCurso,
            'cursos_activos' => $this->cursosActivos,
        ];
    }
}
