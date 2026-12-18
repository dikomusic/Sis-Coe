<?php

namespace App\Modules\Carnetizacion\Support;

use Illuminate\Support\Str;

/**
 * Constantes y etiquetas alineadas estrictamente a los CHECK constraints
 * y catálogos existentes en la base de datos de SISCOE.
 */
final class CatalogosCarnetizacion
{
    public const ESTADOS_SOCIO = ['ACTIVO', 'PASIVO', 'BAJA', 'SUSPENDIDO'];

    public const ESTADOS_BENEFICIARIO = ['ACTIVO', 'BAJA', 'SUSPENDIDO'];

    public const ESTADOS_BENEFICIARIO_EDICION = ['ACTIVO', 'SUSPENDIDO'];

    public const EDAD_LIMITE_HIJOS = 25;

    public const GRUPOS_SANGUINEOS = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];

    public const ESTADOS_CREDENCIAL = ['ACTIVO', 'INACTIVO'];

    public const MOTIVOS_EMISION = [
        'AFILIACION' => 'Primera credencial (Afiliación)',
        'RENOVACION_POR_PERDIDA' => 'Reposición por pérdida',
        'RENOVACION_POR_CADUCIDAD' => 'Renovación por vencimiento',
    ];

    public const MOTIVOS_ANULACION_CREDENCIAL = [
        'BAJA_POR_PERDIDA' => 'Baja por pérdida',
        'BAJA_POR_CADUCIDAD' => 'Baja por caducidad',
        'BAJA_POR_MAYORIA_EDAD' => 'Baja por mayoría de edad',
        'BAJA_POR_DIVORCIO' => 'Baja por divorcio',
    ];

    public const TIPOS_DOCUMENTO = [
        'COSSMIL' => 'Carnet COSSMIL',
        'CI_FRONTAL' => 'Cédula de identidad (anverso)',
        'CI_POSTERIOR' => 'Cédula de identidad (reverso)',
        'CERTIFICADO_NACIMIENTO' => 'Certificado de nacimiento',
        'CERTIFICADO_MATRIMONIO' => 'Certificado de matrimonio',
        'CERTIFICADO_DIVORCIO' => 'Certificado de divorcio',
        'CERTIFICADO_DEFUNCION' => 'Certificado de defunción',
        'BOLETA_PAGO' => 'Boleta de pago',
        'RESOLUCION_BAJA' => 'Resolución de baja',
        'OTRO' => 'Otro documento',
    ];

    public const MOTIVOS_BAJA_BENEFICIARIO = [
        'MATRIMONIO' => 'Matrimonio del beneficiario',
        'DIVORCIO' => 'Divorcio / desvinculación',
        'FALLECIMIENTO' => 'Fallecimiento',
        'MAYORIA_EDAD' => 'Mayoría de edad',
        'SOLICITUD_TITULAR' => 'Solicitud del socio titular',
        'OTRO' => 'Otro motivo',
    ];

    public static function esConyuge(?string $nombreParentesco): bool
    {
        if (! $nombreParentesco) {
            return false;
        }
        $n = Str::upper(Str::ascii($nombreParentesco));

        return str_contains($n, 'CONYUG') || str_contains($n, 'ESPOS');
    }

    public static function motivoEstadoCredencialPorBaja(string $motivoBaja): string
    {
        return match ($motivoBaja) {
            'DIVORCIO' => 'BAJA_POR_DIVORCIO',
            'MAYORIA_EDAD' => 'BAJA_POR_MAYORIA_EDAD',
            default => 'BAJA_POR_CADUCIDAD',
        };
    }

    public static function documentoPorMotivoBaja(string $motivoBaja): string
    {
        return match ($motivoBaja) {
            'MATRIMONIO' => 'CERTIFICADO_MATRIMONIO',
            'DIVORCIO' => 'CERTIFICADO_DIVORCIO',
            'FALLECIMIENTO' => 'CERTIFICADO_DEFUNCION',
            default => 'RESOLUCION_BAJA',
        };
    }

    public static function numeroCredencial(int $id): string
    {
        return str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    public static function aplicaLimiteEdad(?string $nombreParentesco, ?bool $flagParentesco = null): bool
    {
        if ($flagParentesco !== null) {
            return $flagParentesco;
        }
        if (! $nombreParentesco) {
            return false;
        }

        return str_contains(Str::upper(Str::ascii($nombreParentesco)), 'HIJ');
    }

    public static function superaEdadLimite(?\Illuminate\Support\Carbon $fechaNacimiento): bool
    {
        return $fechaNacimiento !== null && $fechaNacimiento->age >= self::EDAD_LIMITE_HIJOS;
    }

    public static function fechaCumpleEdadLimite(?\Illuminate\Support\Carbon $fechaNacimiento): ?\Illuminate\Support\Carbon
    {
        return $fechaNacimiento?->copy()->addYears(self::EDAD_LIMITE_HIJOS);
    }
}
