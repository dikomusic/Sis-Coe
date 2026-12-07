<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HorarioInstructor extends Model
{
    protected $table = 'horario_instructores';

    protected $fillable = [
        'horario_curso_id',
        'instructor_id',
        'rol',
    ];

    public function horarioCurso()
    {
        return $this->belongsTo(HorarioCurso::class, 'horario_curso_id');
    }

    public function instructor()
    {
        return $this->belongsTo(Instructor::class, 'instructor_id');
    }
}
