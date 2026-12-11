<?php

namespace App\Modules\Guardia\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\GuardiaMovimiento;
use App\Modules\Guardia\Contracts\MovimientoRepositoryInterface;
use App\Modules\Guardia\Contracts\VehiculoGuardiaRepositoryInterface;
use App\Modules\Guardia\DTOs\RegistrarIngresoDTO;
use App\Modules\Guardia\Http\Requests\RegistrarIngresoRequest;
use App\Modules\Guardia\Services\ControlAccesoService;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuardiaController extends Controller
{
    public function __construct(
        protected ControlAccesoService $controlAccesoService,
        protected MovimientoRepositoryInterface $movimientoRepo,
        protected VehiculoGuardiaRepositoryInterface $vehiculoRepo,
    ) {}

    /**
     * Panel principal de Guardia y Garaje.
     */
    public function index(): View
    {
        $resumen = $this->controlAccesoService->obtenerResumenDashboard();

        return view('pages.guardia.index', compact('resumen'));
    }

    /**
     * Pestaña unificada de Ingresos y Salidas (diseño móvil y escritorio).
     */
    public function control(Request $request): View
    {
        $tab = $request->get('tab') === 'salidas' ? 'salidas' : 'ingreso';
        $dia = trim((string) $request->get('dia', now()->toDateString()));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dia)) {
            $dia = now()->toDateString();
        }
        $q = trim((string) $request->get('q', ''));

        $capacidad = ControlAccesoService::CAPACIDAD_GARAJE;
        $ocupados = $this->movimientoRepo->contarVehiculosDentro();
        $enSitioTotal = $this->movimientoRepo->contarEnSitioTotal();
        $placasRegistradas = $this->vehiculoRepo->getPlacasActivas();
        $movimientosPanel = $this->movimientoRepo->getMovimientosParaPanel($dia, $q);

        return view('pages.guardia.control', compact(
            'tab',
            'dia',
            'q',
            'capacidad',
            'ocupados',
            'enSitioTotal',
            'placasRegistradas',
            'movimientosPanel'
        ));
    }

    /**
     * Redirección compatible hacia la pestaña unificada en modo Ingreso.
     */
    public function ingreso(): RedirectResponse
    {
        return redirect()->route('guardia.control', ['tab' => 'ingreso']);
    }

    /**
     * Persiste un nuevo ingreso vehicular o peatonal.
     */
    public function guardarIngreso(RegistrarIngresoRequest $request): RedirectResponse
    {
        try {
            $dto = RegistrarIngresoDTO::fromRequest($request->validated(), auth()->id());
            $movimiento = $this->controlAccesoService->registrarIngreso($dto);
            $etiqueta = $movimiento->con_vehiculo && $movimiento->placa
                ? $movimiento->placa
                : $movimiento->conductor;

            return redirect()
                ->route('guardia.control', ['tab' => 'salidas'])
                ->with('guardia_toast', "Ingreso de {$etiqueta} registrado correctamente");
        } catch (Exception $e) {
            return redirect()
                ->route('guardia.control', ['tab' => 'ingreso'])
                ->withInput()
                ->with('guardia_error', $e->getMessage());
        }
    }

    /**
     * Listado de vehículos/personas actualmente en sitio (solo lectura para Supervisor, operativo para Guardia).
     */
    public function dentro(Request $request): View
    {
        $filtros = $request->only(['q', 'categoria', 'tipo']);
        $vehiculos = $this->movimientoRepo->getVehiculosDentro($filtros);
        $capacidad = ControlAccesoService::CAPACIDAD_GARAJE;
        $disponibles = max(0, $capacidad - $this->movimientoRepo->contarVehiculosDentro());

        return view('pages.guardia.dentro', compact('vehiculos', 'filtros', 'capacidad', 'disponibles'));
    }

    /**
     * Redirección compatible hacia la pestaña unificada en modo Salidas.
     */
    public function salida(Request $request): RedirectResponse
    {
        return redirect()->route('guardia.control', array_filter([
            'tab' => 'salidas',
            'q' => $request->get('q'),
        ]));
    }

    /**
     * Confirma la salida de un vehículo o persona que se encontraba dentro.
     */
    public function confirmarSalida(int $id): RedirectResponse
    {
        try {
            $movimiento = $this->controlAccesoService->registrarSalida($id, auth()->id());
            $etiqueta = $movimiento->con_vehiculo && $movimiento->placa
                ? $movimiento->placa
                : $movimiento->conductor;

            return redirect()
                ->route('guardia.control', ['tab' => 'salidas'])
                ->with('guardia_toast', "Salida de {$etiqueta} registrada correctamente");
        } catch (Exception $e) {
            return back()->with('guardia_error', $e->getMessage());
        }
    }

    /**
     * Historial completo de movimientos (abiertos y cerrados).
     */
    public function historial(Request $request): View
    {
        $filtros = $request->only(['q', 'desde', 'hasta', 'categoria', 'movimiento']);
        $movimientos = $this->movimientoRepo->getHistorialFiltrado($filtros);

        return view('pages.guardia.historial', compact('movimientos', 'filtros'));
    }

    /**
     * Exporta movimientos del día / búsqueda a Excel (CSV compatible UTF-8 BOM).
     */
    public function exportarExcel(Request $request): StreamedResponse
    {
        $dia = trim((string) $request->get('dia', now()->toDateString()));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dia)) {
            $dia = now()->toDateString();
        }
        $q = trim((string) $request->get('q', ''));
        $movimientos = $this->movimientoRepo->getMovimientosParaPanel($dia, $q);

        $filename = "sirecoe_movimientos_{$dia}.csv";

        return response()->streamDownload(function () use ($movimientos) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Fecha',
                'Hora Ingreso',
                'Hora Salida',
                'Estado',
                'Permanencia',
                'Grado',
                'Nombre Completo',
                'Celular',
                'Placa',
                'Tipo Vehículo',
                'Categoría',
                'Lugar de Ingreso',
                'Detalle',
            ], ';');

            foreach ($movimientos as $m) {
                fputcsv($handle, [
                    $m->fecha_ingreso->format('Y-m-d'),
                    $m->fecha_ingreso->format('H:i:s'),
                    $m->fecha_salida ? $m->fecha_salida->format('H:i:s') : 'En sitio',
                    $m->estado,
                    $m->permanencia_actual,
                    $m->grado ?? 'Civil',
                    $m->conductor,
                    $m->telefono ?? '',
                    $m->placa_display,
                    $m->tipo_vehiculo,
                    $m->categoria,
                    $m->destino,
                    $m->observaciones ?? '',
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Exporta movimientos del día / búsqueda a PDF institucional.
     */
    public function exportarPdf(Request $request): Response
    {
        $dia = trim((string) $request->get('dia', now()->toDateString()));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dia)) {
            $dia = now()->toDateString();
        }
        $q = trim((string) $request->get('q', ''));
        $movimientos = $this->movimientoRepo->getMovimientosParaPanel($dia, $q);
        $enSitio = $movimientos->where('estado', 'DENTRO')->count();

        $pdf = Pdf::loadView('pages.guardia.movimientos_pdf', compact('movimientos', 'dia', 'q', 'enSitio'))
            ->setPaper('letter', 'landscape');

        return $pdf->download("sirecoe_movimientos_{$dia}.pdf");
    }

    /**
     * API AJAX: busca socios titulares, beneficiarios y particulares en la base de datos.
     */
    public function buscarPersona(Request $request): JsonResponse
    {
        $termino = (string) $request->get('q', '');
        $modo = $request->get('modo');
        $modoFiltro = in_array($modo, ['Socio', 'Beneficiario', 'Particular'], true) ? $modo : null;

        $resultados = $this->controlAccesoService->buscarPersonasCarnetizacion($termino, $modoFiltro);

        return response()->json(['data' => $resultados]);
    }

    /**
     * API AJAX: busca información de una placa registrada para autocompletar en ingreso / OCR.
     */
    public function buscarPlaca(Request $request): JsonResponse
    {
        $placa = (string) $request->get('placa', '');
        $resultado = $this->controlAccesoService->buscarPorPlaca($placa);

        return response()->json($resultado);
    }

    /**
     * Limpia registros cerrados del historial para liberar espacio (solo ADMIN / SUPERVISOR_GUARDIA).
     */
    public function vaciarHistorial(Request $request): RedirectResponse
    {
        $alcance = $request->validate([
            'alcance' => 'required|in:antiguos_30,todos_cerrados',
        ])['alcance'];

        $query = GuardiaMovimiento::where('estado', 'SALIO');
        if ($alcance === 'antiguos_30') {
            $query->where('fecha_ingreso', '<', now()->subDays(30));
        }

        $eliminados = $query->delete();

        return redirect()
            ->route('guardia.historial')
            ->with('guardia_toast', "Se eliminaron {$eliminados} movimientos cerrados (los registros activos en sitio se conservaron)");
    }
}
