<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Credencial extends Model
{
    protected $table = 'credenciales';

    protected $fillable = [
        'persona_id',
        'imagen_frontal',
        'imagen_trasera',
        'fecha_emision',
        'fecha_vencimiento',
        'estado',
        'motivo_estado',
    ];

    protected $casts = [
        'fecha_emision'     => 'date',
        'fecha_vencimiento' => 'date',
    ];

    public function persona()
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    public function getEstadoCredencialAttribute(): ?string
    {
        return $this->motivo_estado;
    }

    public function getMotivoAttribute(): string
    {
        return str_replace('_', ' ', (string) $this->motivo_estado);
    }
}
