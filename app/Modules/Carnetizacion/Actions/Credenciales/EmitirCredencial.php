<?php

namespace App\Modules\Carnetizacion\Actions\Credenciales;

use App\Models\Credencial;
use App\Models\Persona;
use App\Modules\Carnetizacion\Exceptions\ReglaDeNegocioException;
use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Emite una credencial en `credenciales` para una `persona_id` (socio o beneficiario activo),
 * validando estados de titular/beneficiario y normativa COE de 25 años en hijos.
 */
final class EmitirCredencial
{
    public const ANIOS_VIGENCIA = 5;

    public function handle(Persona $persona, string $motivoEstado, Carbon $fechaVencimiento): Credencial
    {
        $persona->loadMissing(['socio', 'beneficiario.parentescoRel', 'beneficiario.socioTitular']);

        if (! $persona->socio && ! $persona->beneficiario) {
            throw new ReglaDeNegocioException('La persona debe ser socio titular o beneficiario.');
        }

        if ($persona->socio && in_array($persona->socio->estado_socio, ['BAJA', 'SUSPENDIDO'], true)) {
            throw new ReglaDeNegocioException("Este socio se encuentra en estado {$persona->socio->estado_socio} y no puede recibir una credencial.");
        }

        if ($persona->beneficiario) {
            $ben = $persona->beneficiario;
            if (in_array($ben->estado_beneficiario, ['BAJA', 'SUSPENDIDO'], true)) {
                throw new ReglaDeNegocioException("Este beneficiario se encuentra en estado {$ben->estado_beneficiario} y no puede recibir una credencial.");
            }

            $estadoTitular = $ben->socioTitular?->estado_socio ?? $ben->estado_por_titular;
            if (in_array($estadoTitular, ['BAJA', 'SUSPENDIDO'], true)) {
                throw new ReglaDeNegocioException("El socio titular está en estado {$estadoTitular}; no se puede emitir credencial al beneficiario.");
            }

            // Normativa COE: hijos topan vigencia al cumplir 25 años
            $aplicaLimite = CatalogosCarnetizacion::aplicaLimiteEdad(
                $ben->parentescoRel?->nombre,
                $ben->parentescoRel ? (bool) $ben->parentescoRel->aplica_limite_edad : null
            );

            if ($aplicaLimite && $persona->fecha_nacimiento) {
                $fechaNac = Carbon::parse($persona->fecha_nacimiento);
                if (CatalogosCarnetizacion::superaEdadLimite($fechaNac)) {
                    throw new ReglaDeNegocioException('Normativa COE: este hijo ya cumplió 25 años y no puede recibir credencial de beneficiario.');
                }

                $cumple25 = CatalogosCarnetizacion::fechaCumpleEdadLimite($fechaNac);
                if ($cumple25 && $fechaVencimiento->greaterThan($cumple25)) {
                    $fechaVencimiento = $cumple25->copy();
                }
            }
        }

        if ($fechaVencimiento->lessThanOrEqualTo(today())) {
            throw new ReglaDeNegocioException('La fecha de vencimiento debe ser posterior a hoy.');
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
