<?php

namespace App\Modules\Carnetizacion\Actions\Credenciales;

use App\Models\Credencial;
use App\Models\Persona;
use App\Modules\Carnetizacion\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Emite una credencial en `credenciales` para una `persona_id` (socio o beneficiario activo),
 * inactivando automáticamente cualquier credencial ACTIVO previa de la misma persona.
 */
final class EmitirCredencial
{
    public const ANIOS_VIGENCIA = 5;

    public function handle(Persona $persona, string $motivoEstado, Carbon $fechaVencimiento): Credencial
    {
        if (! $persona->socio && ! $persona->beneficiario) {
            throw new ReglaDeNegocioException('La persona debe ser socio titular o beneficiario.');
        }

        if ($persona->beneficiario && $persona->beneficiario->estado_beneficiario === 'BAJA') {
            throw new ReglaDeNegocioException('Este beneficiario está de baja y no puede recibir una credencial.');
        }

        if ($persona->socio && $persona->socio->estado_socio === 'BAJA') {
            throw new ReglaDeNegocioException('Este socio está de baja y no puede recibir una credencial.');
        }

        return DB::transaction(function () use ($persona, $motivoEstado, $fechaVencimiento) {
            $motivoBajaAnterior = $motivoEstado === 'RENOVACION_POR_PERDIDA'
                ? 'BAJA_POR_PERDIDA'
                : 'BAJA_POR_CADUCIDAD';

            Credencial::where('persona_id', $persona->id)
                ->where('estado', 'ACTIVO')
                ->lockForUpdate()
                ->update([
                    'estado' => 'INACTIVO',
                    'motivo_estado' => $motivoBajaAnterior,
                ]);

            return Credencial::create([
                'persona_id' => $persona->id,
                'fecha_emision' => today(),
                'fecha_vencimiento' => $fechaVencimiento,
                'estado' => 'ACTIVO',
                'motivo_estado' => $motivoEstado,
            ]);
        });
    }
}
