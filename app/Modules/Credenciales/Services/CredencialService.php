<?php

namespace App\Modules\Credenciales\Services;

use App\Modules\Credenciales\Contracts\CredencialRepositoryInterface;
use App\Models\Credencial;
use App\Models\SocioTitular;
use App\Models\BeneficiarioTitular;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;

class CredencialService
{
    public function __construct(
        protected CredencialRepositoryInterface $credencialRepo
    ) {}

    public function obtenerDatosCreacion(string $tipo, int $id): array
    {
        $esSocio = ($tipo === 'socio' || $tipo === 'titular');
        $entidadClass = $esSocio ? SocioTitular::class : BeneficiarioTitular::class;

        $model = $esSocio
            ? SocioTitular::with('credenciales')->findOrFail($id)
            : BeneficiarioTitular::with('credenciales')->findOrFail($id);

        $credenciales = $this->credencialRepo->listarPorEntidad($entidadClass, $id);

        return compact('model', 'credenciales');
    }

    public function obtenerDatosImpresion(string $tipo, int $id): array
    {
        $esSocio = ($tipo === 'socio' || $tipo === 'titular');
        $entidadClass = $esSocio ? SocioTitular::class : BeneficiarioTitular::class;

        $model = $esSocio
            ? SocioTitular::findOrFail($id)
            : BeneficiarioTitular::with('socioTitular')->findOrFail($id);

        $credencial = $this->credencialRepo->obtenerUltimaPorEntidad($entidadClass, $id);

        return compact('model', 'credencial');
    }

    public function obtenerEntidad(string $tipo, int $id): SocioTitular|BeneficiarioTitular
    {
        $esSocio = ($tipo === 'socio' || $tipo === 'titular');

        return $esSocio
            ? SocioTitular::findOrFail($id)
            : BeneficiarioTitular::findOrFail($id);
    }

    public function emitirCredencial(string $tipo, int $id, array $datos, ?UploadedFile $imgFrontal = null, ?UploadedFile $imgTrasera = null): Credencial
    {
        $esSocio = ($tipo === 'socio' || $tipo === 'titular');
        $model = $esSocio
            ? SocioTitular::with('persona')->findOrFail($id)
            : BeneficiarioTitular::with(['persona', 'parentescoRel'])->findOrFail($id);

        $emision = Carbon::parse($datos['fecha_emision']);
        $vencimiento = $this->calcularVencimiento($model, $tipo, $emision);

        $payload = [
            'persona_id'        => $model->persona_id,
            'fecha_emision'     => $emision,
            'fecha_vencimiento' => $vencimiento,
            'estado'            => strtoupper($datos['estado'] ?? 'ACTIVO'),
            'motivo_estado'     => $datos['motivo_estado'] ?? $datos['estado_credencial'] ?? 'AFILIACION',
        ];

        if ($imgFrontal) {
            $payload['imagen_frontal'] = $imgFrontal->store('credenciales', 'public');
        }
        if ($imgTrasera) {
            $payload['imagen_trasera'] = $imgTrasera->store('credenciales', 'public');
        }

        return $this->credencialRepo->crear($payload);
    }

    protected function calcularVencimiento(object $model, string $tipo, Carbon $emision): Carbon
    {
        if ($tipo === 'socio' || $tipo === 'titular') {
            if (strtoupper($model->situacion_actual ?? '') === 'PASIVO') {
                return Carbon::create(2099, 12, 31);
            }

            if (!empty($model->fecha_alta_ejercito)) {
                $fechaAlta = Carbon::parse($model->fecha_alta_ejercito);
                $aniosTranscurridos = $fechaAlta->diffInYears($emision);
                $bloque = floor($aniosTranscurridos / 5);
                return $fechaAlta->copy()->addYears(($bloque + 1) * 5);
            }

            return $emision->copy()->addYears(5);
        }

        // Beneficiarios: límite de edad 25 años para hijos (Normativa COE)
        $vencimiento = $emision->copy()->addYears(5);
        $aplicaLimite = (bool) ($model->parentescoRel?->aplica_limite_edad ?? false);
        $fechaNac = $model->persona?->fecha_nacimiento;

        if ($aplicaLimite && !empty($fechaNac)) {
            $cumple25 = Carbon::parse($fechaNac)->addYears(25);
            if ($vencimiento->gt($cumple25)) {
                $vencimiento = $cumple25;
            }
        }

        return $vencimiento;
    }
}
