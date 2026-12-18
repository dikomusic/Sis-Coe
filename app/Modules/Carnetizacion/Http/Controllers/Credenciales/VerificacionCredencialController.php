<?php

namespace App\Modules\Carnetizacion\Http\Controllers\Credenciales;

use App\Http\Controllers\Controller;
use App\Models\Credencial;
use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use App\Modules\Carnetizacion\Support\TokenVerificacion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Página pública que abre el código QR de la credencial.
 * Cruza estado del plástico, vencimiento, estado del titular/beneficiario y normativa de 25 años.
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
            'persona.beneficiario.socioTitular',
        ])->findOrFail($id);

        $persona = $credencial->persona;
        $socio = $persona?->socio;
        $beneficiario = $persona?->beneficiario;
        $titular = $beneficiario?->socioTitular;
        $vencida = $credencial->fecha_vencimiento?->isPast() ?? false;

        $superaEdadHijo = false;
        if ($beneficiario && $persona?->fecha_nacimiento) {
            $aplicaLimite = CatalogosCarnetizacion::aplicaLimiteEdad(
                $beneficiario->parentescoRel?->nombre,
                $beneficiario->parentescoRel ? (bool) $beneficiario->parentescoRel->aplica_limite_edad : null
            );
            $superaEdadHijo = $aplicaLimite && CatalogosCarnetizacion::superaEdadLimite(Carbon::parse($persona->fecha_nacimiento));
        }

        $bajaPersona = ($socio?->estado_socio === 'BAJA')
            || ($beneficiario?->estado_beneficiario === 'BAJA')
            || ($beneficiario?->estado_por_titular === 'BAJA')
            || ($titular?->estado_socio === 'BAJA')
            || $superaEdadHijo;

        $suspendidaPersona = ($socio?->estado_socio === 'SUSPENDIDO')
            || ($beneficiario?->estado_beneficiario === 'SUSPENDIDO')
            || ($beneficiario?->estado_por_titular === 'SUSPENDIDO')
            || ($titular?->estado_socio === 'SUSPENDIDO');

        $detalleEstado = null;
        if ($credencial->estado !== 'ACTIVO') {
            $estado = 'anulada';
            $detalleEstado = 'Estado inactivo ('.$credencial->motivo.').';
        } elseif ($bajaPersona) {
            $estado = 'anulada';
            $detalleEstado = $superaEdadHijo
                ? 'Beneficiario inhabilitado por mayoría de edad (25 años).'
                : 'Titular o beneficiario registrado en estado de baja.';
        } elseif ($suspendidaPersona) {
            $estado = 'suspendida';
            $detalleEstado = 'Acceso suspendido temporalmente. Regularizar situación en Secretaría.';
        } elseif ($vencida) {
            $estado = 'vencida';
            $detalleEstado = 'Venció el '.$credencial->fecha_vencimiento?->format('d/m/Y').'.';
        } else {
            $estado = 'vigente';
            $detalleEstado = 'La persona está habilitada.';
        }

        $rol = $beneficiario
            ? 'Beneficiario · '.Str::lower($beneficiario->parentescoRel?->nombre ?? 'familiar').' de socio'
            : 'Socio titular';

        $ciOculto = $persona?->ci ? '••••'.Str::substr($persona->ci, -3) : null;

        return view('carnetizacion.credenciales.verificar', [
            'credencial' => $credencial,
            'numero' => CatalogosCarnetizacion::numeroCredencial($credencial->id),
            'estado' => $estado,
            'detalleEstado' => $detalleEstado,
            'nombre' => $persona?->nombre_completo ?? 'No registrado',
            'rol' => $rol,
            'ci' => $ciOculto,
        ]);
    }
}
