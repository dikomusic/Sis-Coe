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
        $guardias = User::whereIn('rol', ['GUARDIA', 'GUARDIA_SALONERO'])->orderBy('name')->pluck('name');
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

        return view('pages.guardia.turnos', compact(
            'view',
            'esSalonero',
            'turnos',
            'turnoActual',
            'turnoEnCurso',
            'miTurno',
            'horarioTextoActual',
            'guardias',
            'relevos',
            'informes',
            'filtros',
            'movimientosDia',
            'novedadesDia',
            'capacidad',
            'informeSeleccionado'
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
}
