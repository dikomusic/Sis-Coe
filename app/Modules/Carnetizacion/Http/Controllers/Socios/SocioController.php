<?php

namespace App\Modules\Carnetizacion\Http\Controllers\Socios;

use App\Http\Controllers\Controller;
use App\Models\ArmaEspecialidad;
use App\Models\Credencial;
use App\Models\Destino;
use App\Models\DocumentoRespaldo;
use App\Models\Grado;
use App\Models\SocioTitular;
use App\Modules\Carnetizacion\Actions\Socios\GuardarSocio;
use App\Modules\Carnetizacion\Http\Requests\GuardarSocioRequest;
use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SocioController extends Controller
{
    public const SECCIONES = ['beneficiarios', 'datos', 'credenciales', 'documentos'];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $filtro = $request->query('filtro');

        $socios = SocioTitular::query()
            ->with(['persona', 'gradoRel'])
            ->withCount(['beneficiarios as activos_count' => fn ($b) => $b->where('estado_beneficiario', 'ACTIVO')])
            ->join('personas', 'personas.id', '=', 'socios_titulares.persona_id')
            ->select('socios_titulares.*')
            ->when($q !== '', function ($consulta) use ($q) {
                if (preg_match('/^\d{3,}/', $q)) {
                    $num = preg_replace('/\D.*$/', '', $q);

                    return $consulta->where(fn ($w) => $w
                        ->where('personas.ci', 'ilike', $num.'%')
                        ->orWhere('socios_titulares.codigo_cossmil', 'ilike', str_replace(' ', '', $q).'%')
                        ->orWhere('socios_titulares.boleta_pago', 'ilike', str_replace(' ', '', $q).'%'));
                }

                foreach (explode(' ', $q) as $palabra) {
                    $patron = '%'.addcslashes($palabra, '\\%_').'%';
                    $consulta->where(fn ($w) => $w
                        ->where('personas.paterno', 'ilike', $patron)
                        ->orWhere('personas.materno', 'ilike', $patron)
                        ->orWhere('personas.nombres', 'ilike', $patron)
                        ->orWhere('personas.ci', 'ilike', $patron)
                        ->orWhere('socios_titulares.codigo_cossmil', 'ilike', $patron));
                }
            })
            ->when($request->query('estado'), fn ($c, $estado) => $c->where('socios_titulares.estado_socio', $estado))
            ->when($filtro === 'conyuges', fn ($c) => $c->whereIn('socios_titulares.id', DB::table('beneficiarios_titulares as b')
                ->join('parentescos as p', 'p.id', '=', 'b.parentesco_id')
                ->where(fn ($w) => $w->where('p.nombre', 'ilike', '%CONYUG%')->orWhere('p.nombre', 'ilike', '%ESPOS%'))
                ->where('b.estado_beneficiario', 'ACTIVO')
                ->groupBy('b.socio_titular_id')
                ->havingRaw('count(*) > 1')
                ->select('b.socio_titular_id')))
            ->when($filtro === 'hijos25', fn ($c) => $c->whereIn('socios_titulares.id', DB::table('beneficiarios_titulares as b')
                ->join('parentescos as p', 'p.id', '=', 'b.parentesco_id')
                ->join('personas as per', 'per.id', '=', 'b.persona_id')
                ->where('b.estado_beneficiario', 'ACTIVO')
                ->where(fn ($w) => $w->where('p.aplica_limite_edad', true)->orWhere('p.nombre', 'ilike', '%HIJ%'))
                ->whereNotNull('per.fecha_nacimiento')
                ->whereDate('per.fecha_nacimiento', '<=', today()->subYears(CatalogosCarnetizacion::EDAD_LIMITE_HIJOS)->toDateString())
                ->select('b.socio_titular_id')))
            ->orderBy('personas.paterno')
            ->orderBy('personas.materno')
            ->orderBy('personas.nombres')
            ->paginate(25)
            ->withQueryString();

        return view('carnetizacion.socios.index', compact('socios', 'q', 'filtro'));
    }

    public function show(Request $request, SocioTitular $socio): View
    {
        $seccion = in_array($request->query('seccion'), self::SECCIONES, true)
            ? $request->query('seccion')
            : 'beneficiarios';

        $socio->load(['persona', 'gradoRel', 'armaRel', 'destinoRel']);

        $beneficiarios = $socio->beneficiarios()
            ->with([
                'persona',
                'parentescoRel',
                'credenciales' => fn ($c) => $c->where('estado', 'ACTIVO')->orderByDesc('fecha_emision'),
            ])
            ->get()
            ->sortBy(fn ($b) => [
                $b->estado_beneficiario === 'BAJA' ? 1 : 0,
                $b->parentescoRel?->nombre ?? '',
                $b->persona?->nombre_completo ?? '',
            ])
            ->values();

        $personaIds = $beneficiarios->pluck('persona_id')->push($socio->persona_id)->unique()->values();

        $credencialPropia = Credencial::where('persona_id', $socio->persona_id)
            ->where('estado', 'ACTIVO')
            ->orderByDesc('fecha_emision')
            ->first();

        $conyugesActivos = $beneficiarios->filter(fn ($b) => $b->estado_beneficiario === 'ACTIVO'
            && CatalogosCarnetizacion::esConyuge($b->parentescoRel?->nombre))->count();

        $credenciales = $seccion === 'credenciales'
            ? Credencial::whereIn('persona_id', $personaIds)
                ->with(['persona.beneficiario.parentescoRel', 'persona.socio'])
                ->orderByDesc('fecha_emision')
                ->orderByDesc('id')
                ->get()
            : collect();

        $documentos = $seccion === 'documentos'
            ? DocumentoRespaldo::whereIn('persona_id', $personaIds)
                ->with(['persona', 'creador'])
                ->latest()
                ->get()
            : collect();

        $rutaFoto = $socio->persona?->foto ? ltrim(preg_replace('#^storage/#', '', (string) $socio->persona->foto), '/') : null;
        $tieneFoto = $rutaFoto !== null && $rutaFoto !== '' && \Illuminate\Support\Facades\Storage::disk('public')->exists($rutaFoto);

        return view('carnetizacion.socios.show', [
            'socio' => $socio,
            'tieneFoto' => $tieneFoto,
            'seccion' => $seccion,
            'beneficiarios' => $beneficiarios,
            'credencialPropia' => $credencialPropia,
            'conyugesActivos' => $conyugesActivos,
            'credenciales' => $credenciales,
            'documentos' => $documentos,
            'personasDelExpediente' => $beneficiarios->pluck('persona')->filter()->prepend($socio->persona),
        ]);
    }

    public function create(): View
    {
        return view('carnetizacion.socios.form', [
            'socio' => new SocioTitular(['estado_socio' => 'ACTIVO']),
        ] + $this->catalogos());
    }

    public function store(GuardarSocioRequest $request, GuardarSocio $guardar): RedirectResponse
    {
        $socio = $guardar->handle(
            $request->validated(),
            null,
            $request->file('foto'),
            $request->personaExistente()
        );

        return redirect()->route('carnetizacion.socios.show', $socio)
            ->with('exito', 'Socio registrado. Ahora puede agregar sus beneficiarios.');
    }

    public function edit(SocioTitular $socio): View
    {
        $socio->load(['persona', 'destinoRel']);

        return view('carnetizacion.socios.form', ['socio' => $socio] + $this->catalogos());
    }

    public function update(GuardarSocioRequest $request, SocioTitular $socio, GuardarSocio $guardar): RedirectResponse
    {
        $guardar->handle($request->validated(), $socio, $request->file('foto'));

        return redirect()->route('carnetizacion.socios.show', $socio)
            ->with('exito', 'Datos del socio guardados.');
    }

    private function catalogos(): array
    {
        return [
            'grados' => Grado::orderBy('orden')->orderBy('nombre')->get(),
            'armas' => ArmaEspecialidad::orderBy('nombre')->get(),
            'destinos' => Destino::orderBy('nombre')->pluck('nombre'),
        ];
    }
}
