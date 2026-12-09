<?php

namespace App\Modules\Carnetizacion\Http\Controllers\Credenciales;

use App\Http\Controllers\Controller;
use App\Models\Credencial;
use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use App\Modules\Carnetizacion\Support\TokenVerificacion;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Página pública que abre el código QR de la credencial.
 */
class VerificacionCredencialController extends Controller
{
    public function show(string $codigo): View
    {
        $id = TokenVerificacion::resolverId($codigo);
        abort_if($id === null, 404);

        $credencial = Credencial::with([
            'persona.socio',
            'persona.beneficiario.parentescoRel',
        ])->findOrFail($id);

        $persona = $credencial->persona;
        $vencida = $credencial->fecha_vencimiento?->isPast() ?? false;

        $estado = match (true) {
            $credencial->estado !== 'ACTIVO' => 'anulada',
            $vencida => 'vencida',
            default => 'vigente',
        };

        $rol = $persona?->beneficiario
            ? 'Beneficiario · '.Str::lower($persona->beneficiario->parentescoRel?->nombre ?? 'familiar').' de socio'
            : 'Socio titular';

        $ciOculto = $persona?->ci ? '••••'.Str::substr($persona->ci, -3) : null;

        return view('carnetizacion.credenciales.verificar', [
            'credencial' => $credencial,
            'numero' => CatalogosCarnetizacion::numeroCredencial($credencial->id),
            'estado' => $estado,
            'nombre' => $persona?->nombre_completo ?? 'No registrado',
            'rol' => $rol,
            'ci' => $ciOculto,
        ]);
    }
}
