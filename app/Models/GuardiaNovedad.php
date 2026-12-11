<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuardiaNovedad extends Model
{
    protected $table = 'guardia_novedades';

    protected $fillable = [
        'user_id',
        'tipo',
        'descripcion',
        'responsable',
        'vehiculo_placa',
        'observaciones_adicionales',
        'foto_comprimida',
        'fecha_registro',
    ];

    protected $casts = [
        'fecha_registro' => 'datetime',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
