<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CicloPiscina extends Model
{
    protected $table = 'ciclos_piscina';

    protected $fillable = [
        'nombre',
        'fecha_inicio',
        'fecha_fin',
        'activo',
        'observacion',
        'usuario_id',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin'    => 'date',
        'activo'       => 'boolean',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function getDiasDuracionAttribute(): int
    {
        if (!$this->fecha_inicio || !$this->fecha_fin) {
            return 0;
        }
        return (int) $this->fecha_inicio->diffInDays($this->fecha_fin) + 1;
    }

    public function toFrontendArray(): array
    {
        return [
            'id'            => $this->id,
            'nombre'        => $this->nombre,
            'fecha_inicio'  => $this->fecha_inicio?->toDateString(),
            'fecha_fin'     => $this->fecha_fin?->toDateString(),
            'inicio_fmt'    => $this->fecha_inicio?->format('d/m/Y'),
            'fin_fmt'       => $this->fecha_fin?->format('d/m/Y'),
            'dias_duracion' => $this->dias_duracion,
            'activo'        => (bool) $this->activo,
            'observacion'   => $this->observacion,
        ];
    }
}
