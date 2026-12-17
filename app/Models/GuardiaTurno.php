<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuardiaTurno extends Model
{
    protected $table = 'guardia_turnos';

    protected $fillable = [
        'codigo',
        'nombre',
        'horario',
        'guardia_asignado',
        'user_id',
        'orden',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
