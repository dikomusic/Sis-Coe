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
        public string $metodoPago = '',
        public string $estado = '',
        public ?int $disciplinaId = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $vista = $request->get('vista', 'comprobantes');
        if (!in_array($vista, ['comprobantes', 'inscripciones'], true)) {
            $vista = 'comprobantes';
        }

        $metodo = strtoupper(trim((string) $request->get('metodo_pago', '')));
        if (!in_array($metodo, ['', 'EFECTIVO', 'QR', 'EXONERADO'], true)) {
            $metodo = '';
        }

        $estado = strtoupper(trim((string) $request->get('estado', '')));
        $estadosValidos = ['', 'EMITIDO', 'ANULADO', 'ACTIVA', 'FINALIZADA', 'ANULADA', 'REPROGRAMADA'];
        if (!in_array($estado, $estadosValidos, true)) {
            $estado = '';
        }

        $fechaDesde = trim((string) $request->get('fecha_desde', '')) ?: null;
        $fechaHasta = trim((string) $request->get('fecha_hasta', '')) ?: null;
        $disciplinaId = $request->filled('disciplina_id') ? (int) $request->get('disciplina_id') : null;

        return new self(
            vista: $vista,
            buscar: trim((string) $request->get('buscar', '')),
            fechaDesde: $fechaDesde,
            fechaHasta: $fechaHasta,
            metodoPago: $metodo,
            estado: $estado,
            disciplinaId: $disciplinaId,
        );
    }

    public function tieneFiltrosActivos(): bool
    {
        return $this->buscar !== ''
            || $this->fechaDesde !== null
            || $this->fechaHasta !== null
            || $this->metodoPago !== ''
            || $this->estado !== ''
            || $this->disciplinaId !== null;
    }
}
