<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ambiente extends Model
{
    protected $table = 'ambientes';

    protected $fillable = [
        'nombre',
        'capacidad_referencial',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function horariosCursos()
    {
        return $this->hasMany(HorarioCurso::class, 'ambiente_id');
    }
}
