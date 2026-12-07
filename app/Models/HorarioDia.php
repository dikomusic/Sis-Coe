<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HorarioDia extends Model
{
    protected $table = 'horario_dias';
    public $timestamps = false;

    protected $fillable = [
        'horario_curso_id',
        'dia_semana',
    ];

    public function horarioCurso()
    {
        return $this->belongsTo(HorarioCurso::class, 'horario_curso_id');
    }
}
