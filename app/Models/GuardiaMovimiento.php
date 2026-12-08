<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuardiaMovimiento extends Model
{
    protected $table = 'guardia_movimientos';

    protected $fillable = [
        'vehiculo_id',
        'persona_id',
        'usuario_ingreso_id',
        'usuario_salida_id',
        'placa',
        'conductor',
        'categoria',
        'tipo_vehiculo',
        'destino',
        'telefono',
        'carnet_ci',
        'observaciones',
        'fecha_ingreso',
        'fecha_salida',
        'duracion_texto',
        'estado',
    ];

    protected $casts = [
        'fecha_ingreso' => 'datetime',
        'fecha_salida' => 'datetime',
    ];

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(GuardiaVehiculo::class, 'vehiculo_id');
    }

    public function usuarioIngreso(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_ingreso_id');
    }

    public function usuarioSalida(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_salida_id');
    }

    public function getPermanenciaActualAttribute(): string
    {
        if ($this->estado === 'SALIO' && $this->duracion_texto) {
            return $this->duracion_texto;
        }

        return self::formatearDuracion($this->fecha_ingreso, $this->fecha_salida ?? now());
    }

    public static function formatearDuracion(Carbon $inicio, Carbon $fin): string
    {
        $minutosTotales = max(0, (int) $inicio->diffInMinutes($fin));
        $horas = intdiv($minutosTotales, 60);
        $minutos = $minutosTotales % 60;

        return sprintf('%d h %02d min', $horas, $minutos);
    }
}
