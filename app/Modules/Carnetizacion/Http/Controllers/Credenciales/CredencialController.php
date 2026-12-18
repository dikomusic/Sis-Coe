<?php

namespace App\Modules\Carnetizacion\Http\Controllers\Credenciales;

use App\Http\Controllers\Controller;
use App\Models\BeneficiarioTitular;
use App\Models\Credencial;
use App\Models\Persona;
use App\Models\SocioTitular;
use App\Modules\Carnetizacion\Actions\Credenciales\EmitirCredencial;
use App\Modules\Carnetizacion\Exceptions\ReglaDeNegocioException;
use App\Modules\Carnetizacion\Http\Requests\AnularCredencialRequest;
use App\Modules\Carnetizacion\Http\Requests\EmitirCredencialRequest;
use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CredencialController extends Controller
{
    public const FILTROS = ['vigentes', 'por_vencer', 'vencidas', 'inactivas'];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $filtro = in_array($request->query('filtro'), self::FILTROS, true)
            ? (string) $request->query('filtro')
            : 'vigentes';

        $hoy = today()->toDateString();
        $en30Dias = today()->addDays(30)->toDateString();

        $query = Credencial::query()
            ->join('personas', 'personas.id', '=', 'credenciales.persona_id')
            ->leftJoin('socios_titulares', 'socios_titulares.persona_id', '=', 'personas.id')
            ->leftJoin('beneficiarios_titulares', 'beneficiarios_titulares.persona_id', '=', 'personas.id')
            ->where(fn ($w) => $w->whereNotNull('socios_titulares.id')->orWhereNotNull('beneficiarios_titulares.id'))
            ->select('credenciales.*')
            ->with([
                'persona.socio.gradoRel',
                'persona.beneficiario.parentescoRel',
                'persona.beneficiario.socioTitular.persona',
            ]);

        match ($filtro) {
            'por_vencer' => $query->where('credenciales.estado', 'ACTIVO')
                ->whereDate('credenciales.fecha_vencimiento', '>=', $hoy)
                ->whereDate('credenciales.fecha_vencimiento', '<=', $en30Dias)
                ->orderBy('credenciales.fecha_vencimiento'),
            'vencidas' => $query->where('credenciales.estado', 'ACTIVO')
                ->whereDate('credenciales.fecha_vencimiento', '<', $hoy)
                ->orderByDesc('credenciales.fecha_vencimiento'),
            'inactivas' => $query->where('credenciales.estado', 'INACTIVO')
                ->orderByDesc('credenciales.updated_at'),
            default => $query->where('credenciales.estado', 'ACTIVO')
                ->whereDate('credenciales.fecha_vencimiento', '>=', $hoy)
                ->orderByDesc('credenciales.fecha_emision'),
        };

        if ($q !== '') {
            $limpio = preg_replace('/^0+/', '', str_replace(' ', '', $q));
            if (ctype_digit($limpio) && $limpio !== '') {
                $idExacto = (int) $limpio;
                $query->where(fn ($w) => $w
                    ->where('credenciales.id', $idExacto)
                    ->orWhere('personas.ci', 'ilike', $q.'%'));
            } else {
                foreach (explode(' ', $q) as $palabra) {
                    if ($palabra === '') {
                        continue;
                    }
                    $patron = '%'.addcslashes($palabra, '\\%_').'%';
                    $query->where(fn ($w) => $w
                        ->where('personas.paterno', 'ilike', $patron)
                        ->orWhere('personas.materno', 'ilike', $patron)
                        ->orWhere('personas.nombres', 'ilike', $patron)
                        ->orWhere('personas.ci', 'ilike', $patron));
                }
            }
        }

        $credenciales = $query
            ->orderByDesc('credenciales.id')
            ->paginate(25)
            ->withQueryString();

        return view('carnetizacion.credenciales.index', [
            'credenciales' => $credenciales,
            'filtro' => $filtro,
            'q' => $q,
            'puedeImprimir' => in_array($filtro, ['vigentes', 'por_vencer'], true),
        ]);
    }

    public function create(Request $request): View
    {
        $socio = SocioTitular::with([
            'persona',
            'beneficiarios' => fn ($b) => $b->where('estado_beneficiario', '<>', 'BAJA')->with(['persona', 'parentescoRel']),
        ])->findOrFail($request->query('socio'));

        $vencimientoDefault = today()->addYears(EmitirCredencial::ANIOS_VIGENCIA);

        $titulares = collect([[
            'persona_id' => $socio->persona_id,
            'texto' => $socio->persona->nombre_completo.' — Socio titular',
            'beneficiario' => null,
            'tope_edad' => null,
        ]])->concat($socio->beneficiarios->map(function (BeneficiarioTitular $b) {
            $aplicaLimite = CatalogosCarnetizacion::aplicaLimiteEdad(
                $b->parentescoRel?->nombre,
                $b->parentescoRel ? (bool) $b->parentescoRel->aplica_limite_edad : null
            );
            $topeEdad = ($aplicaLimite && $b->persona?->fecha_nacimiento)
                ? CatalogosCarnetizacion::fechaCumpleEdadLimite(Carbon::parse($b->persona->fecha_nacimiento))?->format('Y-m-d')
                : null;

            return [
                'persona_id' => $b->persona_id,
                'texto' => $b->persona->nombre_completo.' — '.mb_strtolower($b->parentescoRel?->nombre ?? 'beneficiario'),
                'beneficiario' => $b,
                'tope_edad' => $topeEdad,
            ];
        }));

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
            'vencimiento' => $vencimientoDefault,
        ]);
    }

    public function store(EmitirCredencialRequest $request, EmitirCredencial $emitir): RedirectResponse
    {
        $datos = $request->validated();
        $persona = Persona::with(['socio', 'beneficiario.parentescoRel', 'beneficiario.socioTitular'])
            ->findOrFail($datos['persona_id']);

        $tieneActiva = Credencial::where('persona_id', $persona->id)->where('estado', 'ACTIVO')->exists();
        if ($tieneActiva && $datos['motivo_estado'] === 'AFILIACION') {
            return back()->withInput()->withErrors([
                'motivo_estado' => 'Ya tiene una credencial activa: elija reposición por pérdida o renovación por vencimiento.',
            ]);
        }

        $fechaSolicitada = Carbon::parse($datos['fecha_vencimiento']);

        try {
            $credencial = $emitir->handle($persona, $datos['motivo_estado'], $fechaSolicitada);
        } catch (ReglaDeNegocioException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $numero = CatalogosCarnetizacion::numeroCredencial($credencial->id);
        $notaTope = $credencial->fecha_vencimiento->lessThan($fechaSolicitada)
            ? ' (vencimiento ajustado automáticamente al cumplimiento de los 25 años: '.$credencial->fecha_vencimiento->format('d/m/Y').')'
            : '';

        return redirect()->route('carnetizacion.credenciales.index')
            ->with('exito', "Credencial N.º {$numero} emitida y lista para impresión{$notaTope}.")
            ->with('recien_emitida', $credencial->id);
    }

    public function anular(AnularCredencialRequest $request, Credencial $credencial): RedirectResponse
    {
        $credencial->update([
            'estado' => 'INACTIVO',
            'motivo_estado' => $request->validated('motivo_estado'),
        ]);

        return back()->with('exito', 'Credencial N.º '.CatalogosCarnetizacion::numeroCredencial($credencial->id).' marcada como inactiva.');
    }
}
