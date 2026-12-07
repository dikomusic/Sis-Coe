<?php

namespace App\Models;

/**
 * Alias de compatibilidad hacia la tabla normalizada comprobante_detalles (NDB).
 */
class PagoFactura extends ComprobanteDetalle
{
    protected $table = 'comprobante_detalles';
}
