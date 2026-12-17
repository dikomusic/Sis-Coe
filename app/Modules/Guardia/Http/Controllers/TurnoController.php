<?php

namespace App\Modules\Guardia\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\GuardiaInformeTurno;
use App\Models\User;
use App\Modules\Guardia\Contracts\MovimientoRepositoryInterface;
use App\Modules\Guardia\Contracts\NovedadRepositoryInterface;
use App\Modules\Guardia\Contracts\TurnoRelevoRepositoryInterface;
use App\Modules\Guardia\DTOs\GuardarRelevoDTO;
use App\Modules\Guardia\Http\Requests\CerrarTurnoRequest;
use App\Modules\Guardia\Http\Requests\GuardarRelevoRequest;
use App\Modules\Guardia\Services\ControlAccesoService;
use App\Modules\Guardia\Services\TurnoCierreService;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TurnoController extends Controller
{
    public function __construct(
        protected TurnoRelevoRepositoryInterface $turnoRepo,
        protected TurnoCierreService $turnoService,
        protected MovimientoRepositoryInterface $movimientoRepo,
        protected NovedadRepositoryInterface $novedadRepo,
    ) {}

    public function index(Request $request): View
    {
        $user = auth()->user();
        $esSalonero = $user?->isGuardiaSalonero() ?? false;

        $view = $request->get('tab') === 'informes' ? 'informes' : 'turnos';
        $turnos = $this->turnoRepo->listarTurnos();
        $turnoActual = $esSalonero
            ? ['codigo' => 'SALONERO', 'label' => 'Turno Salonero', 'time' => '08:30 – 17:30', 'index' => 3]
            : $this->turnoService->turnoActualInfo();
        $horarioTextoActual = $esSalonero
            ? now()->locale('es')->isoFormat('DD MMM YYYY') . ' · 08:30 – 17:30'
            : $this->turnoService->horarioTextoTurno($turnoActual['label']);
        $turnoEnCurso = $esSalonero ? null : $turnos->firstWhere('codigo', $turnoActual['codigo']);
        $miTurno = $user?->fresh('guardiaTurno')?->guardiaTurno;
        $guardiasUsuarios = User::with('guardiaTurno')
            ->whereIn('rol', ['GUARDIA', 'GUARDIA_SALONERO'])
            ->orderBy('name')
            ->get();
        $guardias = $guardiasUsuarios->pluck('name');
        $relevos = collect();

        $filtros = $request->only(['fecha', 'turno', 'guardia']);
        if ($esSalonero) {
            $filtros['turno'] = 'Turno Salonero';
        }
        $informes = $this->turnoRepo->listarInformes($filtros);

        $movimientosDia = $esSalonero
            ? ['ingresos' => collect(), 'salidas' => collect(), 'dentro' => collect()]
            : $this->movimientoRepo->getMovimientosDelDia();

        $novedadesDia = $this->novedadRepo->getDelDia();
        if ($esSalonero && $user) {
            $novedadesDia = $novedadesDia->filter(function ($n) use ($user) {
                return (int) $n->user_id === (int) $user->id || ($n->usuario?->rol === 'GUARDIA_SALONERO');
            })->values();
        }

        $capacidad = ControlAccesoService::CAPACIDAD_GARAJE;

        $informeSeleccionado = $request->filled('informe')
            ? $this->turnoRepo->buscarInforme((int) $request->get('informe'))
            : null;

        $relevoInicial = $this->turnoService->datosInicialesRelevo($user);

        return view('pages.guardia.turnos', compact(
            'view',
            'esSalonero',
            'turnos',
            'turnoActual',
            'turnoEnCurso',
            'miTurno',
            'horarioTextoActual',
            'guardias',
            'guardiasUsuarios',
            'relevos',
            'informes',
            'filtros',
            'movimientosDia',
            'novedadesDia',
            'capacidad',
            'informeSeleccionado',
            'relevoInicial'
        ));
    }

    public function asignarGuardia(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'codigo' => 'required|in:MANANA,TARDE,NOCHE',
            'guardia_asignado' => 'required|string|max:120',
        ]);

        $this->turnoService->asignarGuardia($data['codigo'], $data['guardia_asignado']);

        return redirect()
            ->route('guardia.turnos')
            ->with('guardia_toast', 'Guardia asignado al turno correctamente');
    }

    public function registrarRelevo(GuardarRelevoRequest $request): RedirectResponse
    {
        $dto = GuardarRelevoDTO::fromRequest($request->validated(), auth()->id());
        $this->turnoService->registrarRelevo($dto);

        return redirect()
            ->route('guardia.turnos')
            ->with('guardia_toast', 'Recepción y relevo registrados correctamente');
    }

    public function cerrarTurno(CerrarTurnoRequest $request): RedirectResponse
    {
        try {
            $data = $request->validated();
            $informe = $this->turnoService->generarInformeCierre(
                guardiaSaliente: $data['guardia_saliente'],
                guardiaEntrante: trim((string) ($data['guardia_entrante'] ?? '')) ?: 'Por definir',
                observaciones: $data['observaciones'] ?? null,
                novedadesImportantes: $data['novedades_importantes'] ?? null,
                userId: auth()->id(),
                rectificaInformeId: isset($data['rectifica_informe_id']) ? (int) $data['rectifica_informe_id'] : null,
            );

            return redirect()
                ->route('guardia.turnos', ['tab' => 'informes', 'informe' => $informe->id])
                ->with('guardia_toast', "Informe {$informe->numero} generado y guardado");
        } catch (Exception $e) {
            return back()->with('guardia_error', $e->getMessage());
        }
    }

    public function reintentarEnvio(int $id): RedirectResponse
    {
        $this->turnoService->reintentarEnvio($id);

        return redirect()
            ->route('guardia.turnos', ['tab' => 'informes', 'informe' => $id])
            ->with('guardia_toast', 'Informe enviado correctamente al correo institucional');
    }

    public function enviarWhatsapp(int $id): RedirectResponse
    {
        $this->turnoService->marcarWhatsappEnviado($id);

        return redirect()
            ->route('guardia.turnos', ['tab' => 'informes', 'informe' => $id])
            ->with('guardia_toast', 'Enlace seguro enviado por WhatsApp');
    }

    public function rectificar(int $id): RedirectResponse
    {
        try {
            $original = $this->turnoRepo->buscarInforme($id);
            if (!$original) {
                throw new Exception('Informe original no encontrado.');
            }

            $rectificacion = $this->turnoService->generarInformeCierre(
                guardiaSaliente: $original->guardia_saliente,
                guardiaEntrante: $original->guardia_entrante,
                observaciones: 'Aclaración administrativa del cierre.',
                novedadesImportantes: $original->novedades_importantes,
                userId: auth()->id(),
                rectificaInformeId: $original->id,
            );

            return redirect()
                ->route('guardia.turnos', ['tab' => 'informes', 'informe' => $rectificacion->id])
                ->with('guardia_toast', "Rectificación {$rectificacion->numero} generada sin modificar el original");
        } catch (Exception $e) {
            return back()->with('guardia_error', $e->getMessage());
        }
    }

    public function descargarPdf(int $id): Response
    {
        $informe = $this->turnoRepo->buscarInforme($id);
        abort_if(!$informe, 404);

        $capacidad = ControlAccesoService::CAPACIDAD_GARAJE;

        $pdf = Pdf::loadView('pages.guardia.informe_pdf', compact('informe', 'capacidad'))
            ->setPaper('letter', 'portrait');

        return $pdf->download("{$informe->numero}.pdf");
    }

    public function vaciarInformes(Request $request): RedirectResponse
    {
        $alcance = $request->validate([
            'alcance' => 'required|in:antiguos_30,todos',
        ])['alcance'];

        $query = $alcance === 'antiguos_30'
            ? GuardiaInformeTurno::where('fecha_cierre', '<', now()->subDays(30)->toDateString())
            : GuardiaInformeTurno::query();

        $eliminados = $query->delete();

        return redirect()
            ->route('guardia.turnos', ['tab' => 'informes'])
            ->with('guardia_toast', "Se eliminaron {$eliminados} informes de turnos de la base de datos");
    }

    public function generarReporteRelevoPdf(Request $request): Response
    {
        $data = $request->validate([
            'fecha_texto' => 'required|string|max:120',
            'fecha_corta' => 'nullable|string|max:40',
            'hora_relevo' => 'required|string|max:20',
            'personal_saliente' => 'required|string|max:150',
            'personal_entrante' => 'required|string|max:150',
            'fiscal_servicio' => 'required|string|max:150',
            'personal_nota' => 'nullable|string|max:250',
            'puerta_peatonal' => 'required|string|max:250',
            'camaras_texto' => 'required|string|max:500',
            'instalaciones_encabezado' => 'required|string|max:300',
            'instalaciones_detalles_texto' => 'nullable|string|max:4000',
            'vehiculos_parqueados' => 'required|integer|min:0|max:500',
            'parqueos_libres' => 'required|integer|min:0|max:500',
            'vehiculos_coe' => 'required|integer|min:0|max:200',
            'vehiculos_coe_detalles_texto' => 'nullable|string|max:2000',
            'motos_parqueados' => 'required|integer|min:0|max:200',
            'areas_funcionamiento' => 'nullable|array',
            'areas_funcionamiento.*.nombre' => 'nullable|string|max:120',
            'areas_funcionamiento.*.activa' => 'nullable',
            'eventos_salones' => 'nullable|array',
            'eventos_salones.*.nombre' => 'nullable|string|max:120',
            'eventos_salones.*.estado' => 'nullable|string|max:250',
            'eventos_otras_areas' => 'nullable|array',
            'eventos_otras_areas.*.nombre' => 'nullable|string|max:120',
            'eventos_otras_areas.*.estado' => 'nullable|string|max:250',
            'consignas_texto' => 'nullable|string|max:2000',
        ]);

        $splitLines = fn (?string $text) => collect(preg_split('/\r\n|\r|\n/', (string) $text))
            ->map(fn ($l) => trim((string) $l))
            ->filter(fn ($l) => $l !== '')
            ->values()
            ->all();

        $fechaCortaAuto = strtoupper(str_replace('.', '', now()->locale('es')->isoFormat('D- MMM-YY')));

        $reporte = [
            'fecha_texto' => trim($data['fecha_texto']),
            'fecha_corta' => trim((string) ($data['fecha_corta'] ?? '')) ?: $fechaCortaAuto,
            'hora_relevo' => trim($data['hora_relevo']),
            'personal_saliente' => trim($data['personal_saliente']),
            'personal_entrante' => trim($data['personal_entrante']),
            'fiscal_servicio' => trim($data['fiscal_servicio']),
            'personal_nota' => trim((string) ($data['personal_nota'] ?? '')),
            'puerta_peatonal' => trim($data['puerta_peatonal']),
            'camaras_texto' => trim($data['camaras_texto']),
            'instalaciones_encabezado' => trim($data['instalaciones_encabezado']),
            'instalaciones_detalles' => $splitLines($data['instalaciones_detalles_texto'] ?? ''),
            'vehiculos_parqueados' => (int) $data['vehiculos_parqueados'],
            'parqueos_libres' => (int) $data['parqueos_libres'],
            'vehiculos_coe' => (int) $data['vehiculos_coe'],
            'vehiculos_coe_detalles' => $splitLines($data['vehiculos_coe_detalles_texto'] ?? ''),
            'motos_parqueados' => (int) $data['motos_parqueados'],
            'areas_funcionamiento' => collect($data['areas_funcionamiento'] ?? [])->map(fn ($a) => [
                'nombre' => trim((string) ($a['nombre'] ?? '')),
                'activa' => filter_var($a['activa'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ])->filter(fn ($a) => $a['nombre'] !== '')->values()->all(),
            'eventos_salones' => collect($data['eventos_salones'] ?? [])->values()->all(),
            'eventos_otras_areas' => collect($data['eventos_otras_areas'] ?? [])->values()->all(),
            'consignas_lineas' => $splitLines($data['consignas_texto'] ?? ''),
        ];

        $pdf = Pdf::loadView('pages.guardia.relevo_pdf', compact('reporte'))
            ->setPaper('letter', 'portrait');

        return $pdf->download('relevo_servicio_seguridad_' . now()->format('Ymd_His') . '.pdf');
    }

    public function asignarProrrogaRelevo(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'minutos' => 'required|integer|in:0,15,30,45,60,120,180,240,360,480,540',
        ]);

        $guardia = User::whereIn('rol', ['GUARDIA', 'GUARDIA_SALONERO'])->findOrFail($data['user_id']);
        $minutos = (int) $data['minutos'];

        if ($minutos === 0) {
            $guardia->update(['prorroga_relevo_hasta' => null]);

            return redirect()
                ->route('guardia.turnos')
                ->with('guardia_toast', "Prórroga de relevo finalizada para {$guardia->name}");
        }

        $hasta = now()->addMinutes($minutos);
        $guardia->update(['prorroga_relevo_hasta' => $hasta]);

        $etiquetaTiempo = $minutos >= 60 ? ($minutos / 60) . ' h' : "{$minutos} min";

        return redirect()
            ->route('guardia.turnos')
            ->with('guardia_toast', "Prórroga de relevo asignada a {$guardia->name} por {$etiquetaTiempo} (habilitado hasta {$hasta->format('d/m H:i')})");
    }
}
