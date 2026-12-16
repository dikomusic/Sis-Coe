<?php

namespace App\Modules\Cajas\DTOs;

use Illuminate\Http\Request;

readonly class FiltroHistorialDTO
{
    public function __construct(
        public string $vista = 'comprobantes',
        public string $buscar = '',
        public ?string $fechaDesde = null,
        public ?string $fechaHasta = null,
        public string $tipoComprobante = '',
        public string $estado = '',
        public ?int $disciplinaId = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $vista = $request->get('vista', 'comprobantes');
        if (!in_array($vista, ['comprobantes', 'inscripciones'], true)) {
            $vista = 'comprobantes';
        }

        $tipoComp = strtoupper(trim((string) $request->get('tipo_comprobante', '')));
        if (!in_array($tipoComp, ['', 'FACTURA_EXTERNA', 'RECIBO_INTERNO', 'EXONERADO'], true)) {
            $tipoComp = '';
        }

        $estado = strtoupper(trim((string) $request->get('estado', '')));
        $estadosValidos = ['', 'EMITIDO', 'ANULADO', 'ACTIVA', 'VENCIDA', 'FINALIZADA', 'ANULADA', 'REPROGRAMADA'];
        if (!in_array($estado, $estadosValidos, true)) {
            $estado = '';
        }

        $fechaDesde = trim((string) $request->get('fecha_desde', '')) ?: null;
        $fechaHasta = trim((string) $request->get('fecha_hasta', '')) ?: null;
        if ($fechaDesde !== null && $fechaHasta !== null && $fechaDesde > $fechaHasta) {
            [$fechaDesde, $fechaHasta] = [$fechaHasta, $fechaDesde];
        }
        $disciplinaId = $request->filled('disciplina_id') ? (int) $request->get('disciplina_id') : null;

        return new self(
            vista: $vista,
            buscar: trim((string) $request->get('buscar', '')),
            fechaDesde: $fechaDesde,
            fechaHasta: $fechaHasta,
            tipoComprobante: $tipoComp,
            estado: $estado,
            disciplinaId: $disciplinaId,
        );
    }

    public function tieneFiltrosActivos(): bool
    {
        return $this->buscar !== ''
            || $this->fechaDesde !== null
            || $this->fechaHasta !== null
            || $this->tipoComprobante !== ''
            || $this->estado !== ''
            || $this->disciplinaId !== null;
    }
}
