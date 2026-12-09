<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GuardiaVehiculo extends Model
{
    protected $table = 'guardia_vehiculos';

    protected $fillable = [
        'placa',
        'tipo',
        'marca',
        'modelo',
        'color',
        'propietario_vigente',
        'telefono',
        'grado',
        'persona_id',
        'conductores_autorizados',
        'historial_propietarios',
        'historial_conductores',
        'activo',
    ];

    protected $casts = [
        'conductores_autorizados' => 'array',
        'historial_propietarios' => 'array',
        'historial_conductores' => 'array',
        'activo' => 'boolean',
    ];

    public function movimientos(): HasMany
    {
        return $this->hasMany(GuardiaMovimiento::class, 'vehiculo_id');
    }

    public static function normalizarPlaca(string $placa): string
    {
        return strtoupper(trim($placa));
    }

    public static function clavePlaca(string $placa): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($placa)) ?? '';
    }
}
