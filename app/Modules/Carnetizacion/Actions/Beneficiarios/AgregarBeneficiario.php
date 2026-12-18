<?php

namespace App\Modules\Carnetizacion\Actions\Beneficiarios;

use App\Models\BeneficiarioTitular;
use App\Models\Parentesco;
use App\Models\Persona;
use App\Models\SocioTitular;
use App\Models\User;
use App\Modules\Carnetizacion\Actions\Documentos\GuardarDocumento;
use App\Modules\Carnetizacion\Actions\Personas\GuardarPersona;
use App\Modules\Carnetizacion\Exceptions\ReglaDeNegocioException;
use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Registra un beneficiario en `personas` + `beneficiarios_titulares` y, opcionalmente,
 * su documento respaldo en `documentos_respaldo`.
 */
final class AgregarBeneficiario
{
    public function __construct(
        private GuardarPersona $guardarPersona,
        private GuardarDocumento $guardarDocumento,
    ) {}

    public function handle(
        SocioTitular $socio,
        array $datos,
        User $usuario,
        ?Persona $existente = null,
        ?UploadedFile $foto = null,
        ?UploadedFile $documento = null
    ): BeneficiarioTitular {
        return DB::transaction(function () use ($socio, $datos, $usuario, $existente, $foto, $documento) {
            $parentesco = Parentesco::findOrFail((int) $datos['parentesco_id']);

            if (CatalogosCarnetizacion::esConyuge($parentesco->nombre)) {
                $yaTieneConyuge = $socio->beneficiarios()
                    ->where('estado_beneficiario', 'ACTIVO')
                    ->whereHas('parentescoRel', fn ($q) => $q->where('nombre', 'ilike', '%CONYUG%')->orWhere('nombre', 'ilike', '%ESPOS%'))
                    ->exists();

                if ($yaTieneConyuge) {
                    throw new ReglaDeNegocioException('El socio ya tiene un cónyuge activo registrado. Dé de baja al anterior antes de registrar uno nuevo.');
                }
            }

            // Normativa COE: hijos mayores de 25 años no pueden registrarse como beneficiarios activos
            if (CatalogosCarnetizacion::aplicaLimiteEdad($parentesco->nombre, (bool) $parentesco->aplica_limite_edad)) {
                $fechaNacRaw = $datos['fecha_nacimiento'] ?? $existente?->fecha_nacimiento;
                if ($fechaNacRaw && CatalogosCarnetizacion::superaEdadLimite(\Illuminate\Support\Carbon::parse($fechaNacRaw))) {
                    throw new ReglaDeNegocioException('Normativa COE: los hijos de 25 años o más no pueden registrarse como beneficiarios activos.');
                }
            }

            if ($existente) {
                if ($existente->socio()->exists()) {
                    throw new ReglaDeNegocioException('Esta persona ya está registrada como socio titular.');
                }
                if ($existente->beneficiario()->exists()) {
                    throw new ReglaDeNegocioException('Esta persona ya está vinculada como beneficiario.');
                }
                $faltantes = array_filter(
                    $datos,
                    fn ($v, $k) => $v !== null && in_array($k, GuardarPersona::CAMPOS, true) && $existente->{$k} === null,
                    ARRAY_FILTER_USE_BOTH
                );
                $persona = $this->guardarPersona->handle($faltantes, $existente, $foto, 'BENEFICIARIO');
            } else {
                $persona = $this->guardarPersona->handle($datos, null, $foto, 'BENEFICIARIO');
            }

            $estadoPorTitular = in_array($socio->estado_socio, ['BAJA', 'SUSPENDIDO'], true)
                ? $socio->estado_socio
                : 'ACTIVO';

            $beneficiario = BeneficiarioTitular::create([
                'socio_titular_id' => $socio->id,
                'persona_id' => $persona->id,
                'parentesco_id' => $parentesco->id,
                'codigo_cossmil' => $datos['codigo_cossmil'] ?? null,
                'fecha_alta_coe' => $datos['fecha_alta_coe'] ?? today()->format('Y-m-d'),
                'estado_beneficiario' => 'ACTIVO',
                'estado_por_titular' => $estadoPorTitular,
                'observacion' => $datos['observacion'] ?? null,
            ]);

            if ($documento) {
                $tipoDoc = $datos['tipo_documento'] ?? 'OTRO';
                $this->guardarDocumento->handle($persona, $tipoDoc, $documento, $usuario, 'Respaldo de alta como beneficiario');
            }

            return $beneficiario;
        });
    }
}
