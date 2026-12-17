<?php

namespace App\Modules\Cajas\DTOs;

readonly class GuardarReprogramacionDTO
{
    public function __construct(
        public int $tarjetaInscripcionId,
        public string $tipoReprogramacion,
        public ?string $nuevaFechaVencimiento,
        public string $motivo,
        public ?string $hojaRuta,
        public string $autorizadoPor,
        public ?string $evidenciaArchivo = null,
        public ?int $nuevoTitularId = null,
        public ?int $nuevoHorarioId = null,
        public ?int $usuarioId = null,
    ) {}

    public static function fromRequest(array $data, ?string $evidenciaPath, ?int $usuarioId = null): self
    {
        $tipo = strtoupper(trim((string) ($data['tipo_reprogramacion'] ?? 'EXTENSION_FECHA')));
        $hojaRuta = isset($data['hoja_ruta']) && trim((string) $data['hoja_ruta']) !== ''
            ? mb_strtoupper(trim((string) $data['hoja_ruta']), 'UTF-8')
            : null;
        $autorizadoDefault = in_array($tipo, ['CAMBIO_TITULAR_HORARIO', 'CAMBIO_HORARIO_DOCENTE'], true)
            ? 'CAJAS (VENTANILLA)'
            : 'GERENCIA COE';
        $autorizado = isset($data['autorizado_por']) && trim((string) $data['autorizado_por']) !== ''
            ? mb_strtoupper(trim((string) $data['autorizado_por']), 'UTF-8')
            : $autorizadoDefault;

        $motivo = isset($data['motivo']) && trim((string) $data['motivo']) !== ''
            ? trim((string) $data['motivo'])
            : ($tipo === 'CAMBIO_HORARIO_DOCENTE' ? 'Cambio rápido de horario y docente (1/1)' : 'Reprogramación registrada');

        return new self(
            tarjetaInscripcionId: (int) $data['tarjeta_inscripcion_id'],
            tipoReprogramacion: $tipo,
            nuevaFechaVencimiento: !empty($data['nueva_fecha_vencimiento']) ? $data['nueva_fecha_vencimiento'] : null,
            motivo: $motivo,
            hojaRuta: $hojaRuta,
            autorizadoPor: $autorizado,
            evidenciaArchivo: $evidenciaPath,
            nuevoTitularId: !empty($data['nuevo_titular_id']) ? (int) $data['nuevo_titular_id'] : null,
            nuevoHorarioId: !empty($data['nuevo_horario_id']) ? (int) $data['nuevo_horario_id'] : null,
            usuarioId: $usuarioId,
        );
    }
}
