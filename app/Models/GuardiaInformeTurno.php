<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuardiaInformeTurno extends Model
{
    protected $table = 'guardia_informes_turnos';

    protected $fillable = [
        'numero',
        'fecha_cierre',
        'turno',
        'horario_texto',
        'guardia_saliente',
        'guardia_entrante',
        'hora_cierre',
        'generado_en',
        'estado_documento',
        'estado_notificacion',
        'destinatario',
        'whatsapp_enviado',
        'huella_digital',
        'observaciones',
        'novedades_importantes',
        'ingresos_snapshot',
        'salidas_snapshot',
        'vehiculos_dentro_snapshot',
        'novedades_snapshot',
        'rectifica_numero',
        'user_id',
    ];

    protected $casts = [
        'fecha_cierre' => 'date',
        'whatsapp_enviado' => 'boolean',
        'ingresos_snapshot' => 'array',
        'salidas_snapshot' => 'array',
        'vehiculos_dentro_snapshot' => 'array',
        'novedades_snapshot' => 'array',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
