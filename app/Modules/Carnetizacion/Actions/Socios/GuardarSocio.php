<?php

namespace App\Modules\Carnetizacion\Actions\Socios;

use App\Models\Destino;
use App\Models\SocioTitular;
use App\Modules\Carnetizacion\Actions\Personas\GuardarPersona;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Crea o actualiza un socio en `personas` + `socios_titulares` + catálogo `destinos`.
 */
final class GuardarSocio
{
    public function __construct(private GuardarPersona $guardarPersona) {}

    public function handle(array $datos, ?SocioTitular $socio = null, ?UploadedFile $foto = null): SocioTitular
    {
        return DB::transaction(function () use ($datos, $socio, $foto) {
            $persona = $this->guardarPersona->handle($datos, $socio?->persona, $foto, 'SOCIO');

            $socio ??= new SocioTitular(['persona_id' => $persona->id]);
            $socio->fill(Arr::only($datos, [
                'boleta_pago', 'codigo_cossmil', 'grado_id', 'arma_id',
                'situacion_actual', 'fecha_alta_ejercito', 'fecha_alta_coe', 'estado_socio',
            ]));

            $socio->destino_id = empty($datos['destino'])
                ? null
                : Destino::firstOrCreate(['nombre' => Str::upper(trim((string) $datos['destino']))])->id;

            $socio->save();

            return $socio;
        });
    }
}
