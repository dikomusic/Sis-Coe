<?php

namespace App\Modules\Guardia\Http\Controllers;

use App\Http\Controllers\Controller;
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
        $view = $request->get('tab') === 'informes' ? 'informes' : 'turnos';
        $turnos = $this->turnoRepo->listarTurnos();
        $turnoActual = $this->turnoService->turnoActualInfo();
        $horarioTextoActual = $this->turnoService->horarioTextoTurno($turnoActual['label']);
        $turnoEnCurso = $turnos->firstWhere('codigo', $turnoActual['codigo']);
        $miTurno = auth()->user()?->fresh('guardiaTurno')?->guardiaTurno;
        $guardias = User::where('rol', 'GUARDIA')->orderBy('name')->pluck('name');
        $relevos = $this->turnoRepo->listarRelevos(20);

        $filtros = $request->only(['fecha', 'turno', 'guardia']);
        $informes = $this->turnoRepo->listarInformes($filtros);

        $movimientosDia = $this->movimientoRepo->getMovimientosDelDia();
        $novedadesDia = $this->novedadRepo->getDelDia();
        $capacidad = ControlAccesoService::CAPACIDAD_GARAJE;

        $informeSeleccionado = $request->filled('informe')
            ? $this->turnoRepo->buscarInforme((int) $request->get('informe'))
            : null;

        return view('pages.guardia.turnos', compact(
            'view',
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
}
