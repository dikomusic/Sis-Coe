<?php

namespace App\Modules\Carnetizacion\Http\Controllers\Beneficiarios;

use App\Http\Controllers\Controller;
use App\Models\BeneficiarioTitular;
use App\Models\Credencial;
use App\Models\Parentesco;
use App\Models\SocioTitular;
use App\Modules\Carnetizacion\Actions\Beneficiarios\AgregarBeneficiario;
use App\Modules\Carnetizacion\Actions\Beneficiarios\DarDeBaja;
use App\Modules\Carnetizacion\Actions\Personas\GuardarPersona;
use App\Modules\Carnetizacion\Exceptions\ReglaDeNegocioException;
use App\Modules\Carnetizacion\Http\Requests\DarDeBajaBeneficiarioRequest;
use App\Modules\Carnetizacion\Http\Requests\GuardarBeneficiarioRequest;
use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BeneficiarioController extends Controller
{
    public function create(SocioTitular $socio): View
    {
        $socio->load('persona');

        return view('carnetizacion.beneficiarios.form', $this->datosFormulario($socio, new BeneficiarioTitular([
            'estado_beneficiario' => 'ACTIVO',
        ])));
    }

    public function store(
        GuardarBeneficiarioRequest $request,
        SocioTitular $socio,
        AgregarBeneficiario $agregar
    ): RedirectResponse {
        try {
            $b = $agregar->handle(
                $socio,
                $request->validated(),
                $request->user(),
                $request->personaExistente(),
                $request->file('foto'),
                $request->file('documento')
            );
        } catch (ReglaDeNegocioException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(route('carnetizacion.socios.show', $socio).'#beneficiario-'.$b->id)
            ->with('exito', "{$b->persona->nombre_completo} fue agregado como beneficiario.");
    }

    public function edit(BeneficiarioTitular $beneficiario): View
    {
        $beneficiario->load(['persona', 'socioTitular.persona']);

        return view('carnetizacion.beneficiarios.form', $this->datosFormulario($beneficiario->socioTitular, $beneficiario));
    }

    public function update(
        GuardarBeneficiarioRequest $request,
        BeneficiarioTitular $beneficiario,
        GuardarPersona $guardarPersona
    ): RedirectResponse {
        $datos = $request->validated();

        try {
            DB::transaction(function () use ($request, $datos, $beneficiario, $guardarPersona) {
                $parentesco = Parentesco::findOrFail((int) $datos['parentesco_id']);

                // Validar cónyuge único activo al editar parentesco o estado
                if (
                    ($datos['estado_beneficiario'] ?? $beneficiario->estado_beneficiario) === 'ACTIVO'
                    && CatalogosCarnetizacion::esConyuge($parentesco->nombre)
                ) {
                    $otroConyuge = BeneficiarioTitular::where('socio_titular_id', $beneficiario->socio_titular_id)
                        ->where('id', '<>', $beneficiario->id)
                        ->where('estado_beneficiario', 'ACTIVO')
                        ->whereHas('parentescoRel', fn ($q) => $q->where('nombre', 'ilike', '%CONYUG%')->orWhere('nombre', 'ilike', '%ESPOS%'))
                        ->exists();

                    if ($otroConyuge) {
                        throw new ReglaDeNegocioException('El socio ya tiene otro cónyuge activo registrado. Dé de baja al anterior primero.');
                    }
                }

                // Normativa COE: impedir dejar ACTIVO a un hijo que ya cumplió 25 años
                if (
                    ($datos['estado_beneficiario'] ?? $beneficiario->estado_beneficiario) === 'ACTIVO'
                    && CatalogosCarnetizacion::aplicaLimiteEdad($parentesco->nombre, (bool) $parentesco->aplica_limite_edad)
                ) {
                    $fechaNacRaw = $datos['fecha_nacimiento'] ?? $beneficiario->persona?->fecha_nacimiento;
                    if ($fechaNacRaw && CatalogosCarnetizacion::superaEdadLimite(Carbon::parse($fechaNacRaw))) {
                        throw new ReglaDeNegocioException('Normativa COE: los hijos de 25 años o más no pueden mantenerse como beneficiarios activos. Use la opción Dar de baja.');
                    }
                }

                $guardarPersona->handle($datos, $beneficiario->persona, $request->file('foto'), 'BENEFICIARIO');
                $beneficiario->update($request->safe()->only([
                    'parentesco_id',
                    'codigo_cossmil',
                    'fecha_alta_coe',
                    'estado_beneficiario',
                    'observacion',
                ]));
            });
        } catch (ReglaDeNegocioException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(route('carnetizacion.socios.show', $beneficiario->socio_titular_id).'#beneficiario-'.$beneficiario->id)
            ->with('exito', 'Datos de '.$beneficiario->persona->nombre_completo.' guardados.');
    }

    public function baja(BeneficiarioTitular $beneficiario): View|RedirectResponse
    {
        $beneficiario->load(['persona', 'parentescoRel', 'socioTitular.persona', 'socioTitular.gradoRel']);
        if ($beneficiario->estado_beneficiario === 'BAJA') {
            return redirect()->route('carnetizacion.socios.show', $beneficiario->socio_titular_id)
                ->with('error', 'Este beneficiario ya está de baja.');
        }

        $motivos = DarDeBaja::motivosPara($beneficiario);
        $credencialActiva = Credencial::where('persona_id', $beneficiario->persona_id)
            ->where('estado', 'ACTIVO')
            ->exists();

        return view('carnetizacion.beneficiarios.baja', [
            'b' => $beneficiario,
            'motivos' => $motivos,
            'credencialActiva' => $credencialActiva,
        ]);
    }

    public function darDeBaja(
        DarDeBajaBeneficiarioRequest $request,
        BeneficiarioTitular $beneficiario,
        DarDeBaja $darDeBaja
    ): RedirectResponse {
        $datos = $request->validated();

        $teniaCredencial = Credencial::where('persona_id', $beneficiario->persona_id)
            ->where('estado', 'ACTIVO')
            ->exists();

        try {
            $darDeBaja->handle(
                $beneficiario,
                $datos['motivo'],
                Carbon::parse($datos['fecha']),
                $request->user(),
                $request->file('documento'),
                $datos['observacion'] ?? null
            );
        } catch (ReglaDeNegocioException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('carnetizacion.socios.show', $beneficiario->socio_titular_id)
            ->with('exito', $beneficiario->persona->nombre_completo.' fue dado de baja.'.($teniaCredencial ? ' Su credencial activa quedó inactiva.' : ''));
    }

    public function reactivar(Request $request, BeneficiarioTitular $beneficiario): RedirectResponse
    {
        $beneficiario->loadMissing(['persona', 'parentescoRel']);

        if ($beneficiario->estado_beneficiario === 'ACTIVO') {
            return back()->with('exito', 'Este beneficiario ya está activo.');
        }

        $parentesco = $beneficiario->parentescoRel;
        if (CatalogosCarnetizacion::esConyuge($parentesco?->nombre)) {
            $otroConyuge = BeneficiarioTitular::where('socio_titular_id', $beneficiario->socio_titular_id)
                ->where('id', '<>', $beneficiario->id)
                ->where('estado_beneficiario', 'ACTIVO')
                ->whereHas('parentescoRel', fn ($q) => $q->where('nombre', 'ilike', '%CONYUG%')->orWhere('nombre', 'ilike', '%ESPOS%'))
                ->exists();

            if ($otroConyuge) {
                return back()->with('error', 'El socio ya tiene otro cónyuge activo. Dé de baja al otro antes de reactivar.');
            }
        }

        // Normativa COE: no reactivar hijos que ya cumplieron 25 años
        if (
            CatalogosCarnetizacion::aplicaLimiteEdad($parentesco?->nombre, $parentesco ? (bool) $parentesco->aplica_limite_edad : null)
            && $beneficiario->persona?->fecha_nacimiento
            && CatalogosCarnetizacion::superaEdadLimite(Carbon::parse($beneficiario->persona->fecha_nacimiento))
        ) {
            return back()->with('error', 'Normativa COE: no se puede reactivar a un hijo de 25 años o más como beneficiario.');
        }

        $nota = '[REACTIVADO '.now()->format('d/m/Y').' · '.$request->user()->name.']';
        $obsActual = trim((string) $beneficiario->observacion);

        $beneficiario->update([
            'estado_beneficiario' => 'ACTIVO',
            'observacion' => $obsActual !== '' ? "{$obsActual}\n{$nota}" : $nota,
        ]);

        return redirect()->to(route('carnetizacion.socios.show', $beneficiario->socio_titular_id).'#beneficiario-'.$beneficiario->id)
            ->with('exito', $beneficiario->persona->nombre_completo.' vuelve a estar activo.');
    }

    private function datosFormulario(SocioTitular $socio, BeneficiarioTitular $beneficiario): array
    {
        return [
            'socio' => $socio,
            'beneficiario' => $beneficiario,
            'parentescos' => Parentesco::orderBy('nombre')->get(),
        ];
    }
}
