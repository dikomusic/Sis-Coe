<?php

namespace App\Modules\Carnetizacion\Actions\Beneficiarios;

use App\Models\BeneficiarioTitular;
use App\Models\Credencial;
use App\Models\User;
use App\Modules\Carnetizacion\Actions\Documentos\GuardarDocumento;
use App\Modules\Carnetizacion\Exceptions\ReglaDeNegocioException;
use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Da de baja un beneficiario en `beneficiarios_titulares`, guarda el respaldo en
 * `documentos_respaldo` y pasa a INACTIVO sus credenciales activas en `credenciales`.
 */
final class DarDeBaja
{
    public function __construct(private GuardarDocumento $guardarDocumento) {}

    public static function motivosPara(BeneficiarioTitular $beneficiario): array
    {
        $conyuge = CatalogosCarnetizacion::esConyuge($beneficiario->parentescoRel?->nombre);

        return array_values(array_filter(array_keys(CatalogosCarnetizacion::MOTIVOS_BAJA_BENEFICIARIO), fn ($m) => match ($m) {
            'DIVORCIO' => $conyuge,
            'MATRIMONIO' => ! $conyuge,
            default => true,
        }));
    }

    public function handle(
        BeneficiarioTitular $beneficiario,
        string $motivo,
        Carbon $fecha,
        User $usuario,
        ?UploadedFile $documento = null,
        ?string $observacion = null
    ): BeneficiarioTitular {
        if ($beneficiario->estado_beneficiario === 'BAJA') {
            throw new ReglaDeNegocioException('Este beneficiario ya se encuentra de baja.');
        }

        return DB::transaction(function () use ($beneficiario, $motivo, $fecha, $usuario, $documento, $observacion) {
            $etiquetaMotivo = CatalogosCarnetizacion::MOTIVOS_BAJA_BENEFICIARIO[$motivo] ?? $motivo;
            $nota = trim("[BAJA {$fecha->format('d/m/Y')} · {$etiquetaMotivo} · {$usuario->name}] ".($observacion ?? ''));
            $obsActual = trim((string) $beneficiario->observacion);

            $beneficiario->update([
                'estado_beneficiario' => 'BAJA',
                'observacion' => $obsActual !== '' ? "{$obsActual}\n{$nota}" : $nota,
            ]);

            Credencial::where('persona_id', $beneficiario->persona_id)
                ->where('estado', 'ACTIVO')
                ->update([
                    'estado' => 'INACTIVO',
                    'motivo_estado' => CatalogosCarnetizacion::motivoEstadoCredencialPorBaja($motivo),
                ]);

            if ($documento && $beneficiario->persona) {
                $this->guardarDocumento->handle(
                    $beneficiario->persona,
                    CatalogosCarnetizacion::documentoPorMotivoBaja($motivo),
                    $documento,
                    $usuario,
                    "Respaldo de baja ({$etiquetaMotivo})"
                );
            }

            return $beneficiario;
        });
    }
}
