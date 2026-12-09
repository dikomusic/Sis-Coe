<?php

namespace App\Modules\Carnetizacion\Http\Controllers\Credenciales;

use App\Http\Controllers\Controller;
use App\Models\BeneficiarioTitular;
use App\Models\Credencial;
use App\Models\Persona;
use App\Models\SocioTitular;
use App\Modules\Carnetizacion\Actions\Credenciales\EmitirCredencial;
use App\Modules\Carnetizacion\Exceptions\ReglaDeNegocioException;
use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CredencialController extends Controller
{
    public function index(): View
    {
        $con = [
            'persona.socio.gradoRel',
            'persona.beneficiario.parentescoRel',
            'persona.beneficiario.socioTitular.persona',
        ];

        return view('carnetizacion.credenciales.index', [
            'activas' => Credencial::where('estado', 'ACTIVO')
                ->whereHas('persona', fn ($q) => $q->whereHas('socio')->orWhereHas('beneficiario'))
                ->with($con)
                ->orderByDesc('fecha_emision')
                ->orderByDesc('id')
                ->limit(100)
                ->get(),
            'inactivas' => Credencial::where('estado', 'INACTIVO')
                ->whereHas('persona', fn ($q) => $q->whereHas('socio')->orWhereHas('beneficiario'))
                ->with($con)
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->limit(25)
                ->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $socio = SocioTitular::with([
            'persona',
            'beneficiarios' => fn ($b) => $b->where('estado_beneficiario', '<>', 'BAJA')->with(['persona', 'parentescoRel']),
        ])->findOrFail($request->query('socio'));

        $titulares = collect([[
            'persona_id' => $socio->persona_id,
            'texto' => $socio->persona->nombre_completo.' — Socio titular',
            'beneficiario' => null,
        ]])->concat($socio->beneficiarios->map(fn (BeneficiarioTitular $b) => [
            'persona_id' => $b->persona_id,
            'texto' => $b->persona->nombre_completo.' — '.mb_strtolower($b->parentescoRel?->nombre ?? 'beneficiario'),
            'beneficiario' => $b,
        ]));

        $personaIds = $titulares->pluck('persona_id')->all();
        $vigentes = Credencial::whereIn('persona_id', $personaIds)
            ->where('estado', 'ACTIVO')
            ->get()
            ->keyBy('persona_id');

        $elegidoDefault = $socio->persona_id;
        if ($benId = $request->query('beneficiario')) {
            $elegidoDefault = $socio->beneficiarios->firstWhere('id', (int) $benId)?->persona_id ?? $socio->persona_id;
        }

        return view('carnetizacion.credenciales.create', [
            'socio' => $socio,
            'titulares' => $titulares,
            'elegido' => (string) old('persona_id', (string) $elegidoDefault),
            'vigentes' => $vigentes,
            'vencimiento' => today()->addYears(EmitirCredencial::ANIOS_VIGENCIA),
        ]);
    }

    public function store(Request $request, EmitirCredencial $emitir): RedirectResponse
    {
        $socio = SocioTitular::with('beneficiarios')->findOrFail($request->input('socio_id'));
        $personasPermitidas = $socio->beneficiarios->pluck('persona_id')->push($socio->persona_id)->all();

        $datos = $request->validate([
            'persona_id' => ['required', 'integer', Rule::in($personasPermitidas)],
            'motivo_estado' => ['required', Rule::in(array_keys(CatalogosCarnetizacion::MOTIVOS_EMISION))],
            'fecha_vencimiento' => ['required', 'date', 'after:today'],
        ], [], [
            'persona_id' => 'titular de la credencial',
            'motivo_estado' => 'motivo de emisión',
            'fecha_vencimiento' => 'fecha de vencimiento',
        ]);

        $persona = Persona::with(['socio', 'beneficiario'])->findOrFail($datos['persona_id']);

        $tieneActiva = Credencial::where('persona_id', $persona->id)->where('estado', 'ACTIVO')->exists();
        if ($tieneActiva && $datos['motivo_estado'] === 'AFILIACION') {
            return back()->withInput()->withErrors([
                'motivo_estado' => 'Ya tiene una credencial activa: elija reposición por pérdida o renovación por vencimiento.',
            ]);
        }

        try {
            $credencial = $emitir->handle($persona, $datos['motivo_estado'], Carbon::parse($datos['fecha_vencimiento']));
        } catch (ReglaDeNegocioException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $numero = CatalogosCarnetizacion::numeroCredencial($credencial->id);

        return redirect()->route('carnetizacion.credenciales.index')
            ->with('exito', "Credencial N.º {$numero} emitida y lista para impresión.")
            ->with('recien_emitida', $credencial->id);
    }

    public function anular(Request $request, Credencial $credencial): RedirectResponse
    {
        $datos = $request->validate([
            'motivo_estado' => ['required', Rule::in(array_keys(CatalogosCarnetizacion::MOTIVOS_ANULACION_CREDENCIAL))],
        ]);

        $credencial->update([
            'estado' => 'INACTIVO',
            'motivo_estado' => $datos['motivo_estado'],
        ]);

        return back()->with('exito', 'Credencial N.º '.CatalogosCarnetizacion::numeroCredencial($credencial->id).' marcada como inactiva.');
    }
}
