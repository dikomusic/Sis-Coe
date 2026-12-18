<?php

namespace App\Modules\Carnetizacion\Actions\Socios;

use App\Models\Credencial;
use App\Models\Destino;
use App\Models\Persona;
use App\Models\SocioTitular;
use App\Modules\Carnetizacion\Actions\Personas\GuardarPersona;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Crea o actualiza un socio en `personas` + `socios_titulares` + catálogo `destinos`,
 * propagando cambios de estado (BAJA / SUSPENDIDO / ACTIVO) a beneficiarios y credenciales.
 */
final class GuardarSocio
{
    public function __construct(private GuardarPersona $guardarPersona) {}

    public function handle(
        array $datos,
        ?SocioTitular $socio = null,
        ?UploadedFile $foto = null,
        ?Persona $existente = null
    ): SocioTitular {
        return DB::transaction(function () use ($datos, $socio, $foto, $existente) {
            $estadoAnterior = $socio?->estado_socio;
            $personaBase = $socio?->persona ?? $existente;

            $persona = $this->guardarPersona->handle($datos, $personaBase, $foto, 'SOCIO');

            $socio ??= new SocioTitular(['persona_id' => $persona->id]);
            $socio->fill(Arr::only($datos, [
                'boleta_pago', 'codigo_cossmil', 'grado_id', 'arma_id',
                'situacion_actual', 'fecha_alta_ejercito', 'fecha_alta_coe', 'estado_socio',
            ]));

            $socio->destino_id = empty($datos['destino'])
                ? null
                : Destino::firstOrCreate(['nombre' => Str::upper(trim((string) $datos['destino']))])->id;

            $socio->save();

            // Propagar estado del titular hacia beneficiarios y credenciales cuando cambia
            if ($socio->estado_socio !== $estadoAnterior) {
                $estadoPorTitular = in_array($socio->estado_socio, ['BAJA', 'SUSPENDIDO'], true)
                    ? $socio->estado_socio
                    : 'ACTIVO';

                $socio->beneficiarios()->update([
                    'estado_por_titular' => $estadoPorTitular,
                ]);

                // En BAJA definitiva, inactivar automáticamente credenciales activas del titular y sus beneficiarios.
                // En SUSPENDIDO se conserva el plástico intacto y el QR bloquea temporalmente el acceso.
                if ($socio->estado_socio === 'BAJA') {
                    $personaIds = $socio->beneficiarios()->pluck('persona_id')->push($socio->persona_id)->unique()->all();

                    Credencial::whereIn('persona_id', $personaIds)
                        ->where('estado', 'ACTIVO')
                        ->update([
                            'estado' => 'INACTIVO',
                            'motivo_estado' => 'BAJA_POR_CADUCIDAD',
                        ]);
                }
            }

            return $socio;
        });
    }
}
