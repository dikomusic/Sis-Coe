<?php

namespace App\Modules\Cajas\DTOs;

class RegistrarParticularDTO
{
    public function __construct(
        public string $nombres,
        public string $apellidos,
        public ?string $ci = null,
        public ?string $complemento = null,
        public ?string $expedido = 'LP',
        public ?string $fechaNacimiento = null,
        public ?string $sexo = null,
        public ?string $telefono = null,
        public ?string $email = null,
        public ?string $direccion = null,
        public ?string $observaciones = null,
        public ?string $contactoEmergenciaNombre = null,
        public ?string $contactoEmergenciaTelefono = null
    ) {}

    public static function fromRequest(array $data): self
    {
        $ciLimpio = isset($data['ci']) ? trim((string) $data['ci']) : '';

        return new self(
            nombres: mb_strtoupper(trim((string) $data['nombres']), 'UTF-8'),
            apellidos: mb_strtoupper(trim((string) $data['apellidos']), 'UTF-8'),
            ci: $ciLimpio !== '' ? mb_strtoupper($ciLimpio, 'UTF-8') : null,
            complemento: !empty($data['complemento']) ? mb_strtoupper(trim((string) $data['complemento']), 'UTF-8') : null,
            expedido: !empty($data['expedido']) ? mb_strtoupper(trim((string) $data['expedido']), 'UTF-8') : 'LP',
            fechaNacimiento: $data['fecha_nacimiento'] ?? null,
            sexo: $data['sexo'] ?? null,
            telefono: !empty($data['telefono']) ? trim((string) $data['telefono']) : null,
            email: !empty($data['email']) ? trim((string) $data['email']) : null,
            direccion: !empty($data['direccion']) ? mb_strtoupper(trim((string) $data['direccion']), 'UTF-8') : null,
            observaciones: !empty($data['observaciones']) ? mb_strtoupper(trim((string) $data['observaciones']), 'UTF-8') : null,
            contactoEmergenciaNombre: !empty($data['contacto_emergencia_nombre']) ? mb_strtoupper(trim((string) $data['contacto_emergencia_nombre']), 'UTF-8') : null,
            contactoEmergenciaTelefono: !empty($data['contacto_emergencia_telefono']) ? trim((string) $data['contacto_emergencia_telefono']) : null
        );
    }
}
