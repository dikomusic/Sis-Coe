<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentoRespaldo extends Model
{
    protected $table = 'documentos_respaldo';

    protected $fillable = [
        'persona_id',
        'tipo_documento',
        'ruta_archivo',
        'descripcion',
        'creado_por',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function persona()
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    public function creador()
    {
        return $this->belongsTo(User::class, 'creado_por');
    }
}
