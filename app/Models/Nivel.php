<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nivel extends Model
{
    protected $table = 'niveles';

    protected $fillable = ['nombre'];

    public function horariosCursos()
    {
        return $this->hasMany(HorarioCurso::class, 'nivel_id');
    }
}
