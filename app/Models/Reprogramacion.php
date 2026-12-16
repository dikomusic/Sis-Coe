<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reprogramacion extends Model
{
    protected $table = 'reprogramaciones';

    protected $fillable = [
        'inscripcion_id',
        'tipo_reprogramacion',
        'fecha_anterior_vencimiento',
        'nueva_fecha_vencimiento',
        'clases_reprogramadas',
        'motivo',
        'hoja_ruta',
        'evidencia_archivo',
        'persona_anterior_id',
        'persona_nueva_id',
        'horario_anterior_id',
        'horario_nuevo_id',
        'autorizado_por',
        'usuario_id',
    ];

    protected $casts = [
        'fecha_anterior_vencimiento' => 'date',
        'nueva_fecha_vencimiento'    => 'date',
    ];

    public function inscripcion()
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id');
    }

    public function personaAnterior()
    {
        return $this->belongsTo(Persona::class, 'persona_anterior_id');
    }

    public function personaNueva()
    {
        return $this->belongsTo(Persona::class, 'persona_nueva_id');
    }

    public function horarioAnterior()
    {
        return $this->belongsTo(HorarioCurso::class, 'horario_anterior_id');
    }

    public function horarioNuevo()
    {
        return $this->belongsTo(HorarioCurso::class, 'horario_nuevo_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
