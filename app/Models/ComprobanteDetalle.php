<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComprobanteDetalle extends Model
{
    protected $table = 'comprobante_detalles';

    protected $fillable = [
        'comprobante_id',
        'inscripcion_id',
        'importe_base',
        'porcentaje_descuento',
        'monto_descuento',
        'importe_final',
        'tipo_beneficio',
        'motivo_descuento',
        'autorizacion_descuento',
    ];

    protected $casts = [
        'importe_base' => 'decimal:2',
        'porcentaje_descuento' => 'decimal:2',
        'monto_descuento' => 'decimal:2',
        'importe_final' => 'decimal:2',
    ];

    public function comprobante()
    {
        return $this->belongsTo(ComprobantePago::class, 'comprobante_id');
    }

    public function inscripcion()
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id');
    }

    public function getNumeroFacturaAttribute(): string
    {
        return $this->comprobante?->numero_factura ?? 'S/N';
    }

    public function getFechaPagoAttribute()
    {
        return $this->comprobante?->fecha_pago ?? $this->created_at;
    }

    public function getCajeroAttribute()
    {
        return $this->comprobante?->cajero;
    }
}
