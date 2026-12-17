<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuardiaRelevo extends Model
{
    protected $table = 'guardia_relevos';

    protected $fillable = [
        'guardia_saliente',
        'guardia_entrante',
        'observaciones',
        'novedades_importantes',
        'fecha_entrega',
        'fecha_recepcion',
        'user_id',
    ];

    protected $casts = [
        'fecha_entrega' => 'datetime',
        'fecha_recepcion' => 'datetime',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
