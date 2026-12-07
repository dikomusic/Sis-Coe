<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComprobantePago extends Model
{
    protected $table = 'comprobantes_pago';

    protected $fillable = [
        'numero_factura',
        'tipo_comprobante',
        'metodo_pago',
        'estado',
        'fecha_pago',
        'subtotal_base',
        'total_descuento',
        'total_cobrado',
        'cajero_id',
        'observacion',
        'motivo_anulacion',
        'anulado_por',
        'anulado_en',
    ];

    protected $casts = [
        'fecha_pago' => 'datetime',
        'anulado_en' => 'datetime',
        'subtotal_base' => 'decimal:2',
        'total_descuento' => 'decimal:2',
        'total_cobrado' => 'decimal:2',
    ];

    public function detalles()
    {
        return $this->hasMany(ComprobanteDetalle::class, 'comprobante_id');
    }

    public function cajero()
    {
        return $this->belongsTo(User::class, 'cajero_id');
    }

    public function anuladoPor()
    {
        return $this->belongsTo(User::class, 'anulado_por');
    }

    public function estaAnulado(): bool
    {
        return $this->estado === 'ANULADO';
    }
}
