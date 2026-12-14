<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuardiaCronogramaEvento extends Model
{
    protected $table = 'guardia_cronogramas_eventos';

    protected $fillable = [
        'fecha',
        'salones',
        'otras_areas',
        'observaciones',
        'user_id',
    ];

    protected $casts = [
        'fecha' => 'date',
        'salones' => 'array',
        'otras_areas' => 'array',
    ];

    public const SALONES_EVENTOS = [
        'Salón Dorado' => 'sin novedad',
        'salón ingavi' => 'Sin novedad',
        'Salón Plateado' => 'Sin novedad',
        'Jardín Parrillero' => 'Sin novedad',
        '*Parrillero Infantil' => 'sin novedad',
        'Reposo del Guerrero' => 'sin novedad',
        'Salón Alto de la Alianza' => 'sin novedad',
    ];

    public const OTRAS_AREAS_EVENTOS = [
        'Karaoke' => 'cerrado',
        'Snack' => 'cerrado',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function plantillaPorDefecto(): array
    {
        return [
            'salones' => collect(self::SALONES_EVENTOS)->map(fn ($estado, $nombre) => [
                'nombre' => $nombre,
                'estado' => $estado,
            ])->values()->all(),
            'otras_areas' => collect(self::OTRAS_AREAS_EVENTOS)->map(fn ($estado, $nombre) => [
                'nombre' => $nombre,
                'estado' => $estado,
            ])->values()->all(),
        ];
    }
}
