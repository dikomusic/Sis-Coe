<?php

namespace App\Modules\Guardia\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Grado;
use App\Modules\Guardia\Contracts\MovimientoRepositoryInterface;
use App\Modules\Guardia\Contracts\VehiculoGuardiaRepositoryInterface;
use App\Modules\Guardia\DTOs\RegistrarIngresoDTO;
use App\Modules\Guardia\Http\Requests\RegistrarIngresoRequest;
use App\Modules\Guardia\Services\ControlAccesoService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
     * Formulario de registro de ingreso vehicular.
     */
    public function ingreso(): View
    {
        $capacidad = ControlAccesoService::CAPACIDAD_GARAJE;
        $ocupados = $this->movimientoRepo->contarVehiculosDentro();
        $placasRegistradas = $this->vehiculoRepo->getPlacasActivas();
        $grados = Grado::orderBy('id')->get();

        return view('pages.guardia.ingreso', compact('capacidad', 'ocupados', 'placasRegistradas', 'grados'));
    }

    /**
     * Persiste un nuevo ingreso vehicular o peatonal.
     */
    public function guardarIngreso(RegistrarIngresoRequest $request): RedirectResponse
    {
        try {
            $dto = RegistrarIngresoDTO::fromRequest($request->validated(), auth()->id());
            $movimiento = $this->controlAccesoService->registrarIngreso($dto);
            $etiqueta = $movimiento->con_vehiculo ? $movimiento->placa : $movimiento->conductor;

            return redirect()
                ->route('guardia.dentro')
                ->with('guardia_toast', "Ingreso de {$etiqueta} registrado correctamente");
        } catch (Exception $e) {
            return back()
                ->withInput()
                ->with('guardia_error', $e->getMessage());
        }
    }

    /**
     * Listado de vehículos actualmente dentro del garaje.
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
     * Pantalla rápida de búsqueda y registro de salida.
     */
    public function salida(Request $request): View
    {
        $query = trim((string) $request->get('q', ''));
        $todosDentro = $this->movimientoRepo->getVehiculosDentro($query !== '' ? ['q' => $query] : []);
        $resultados = $query !== ''
            ? $todosDentro->take(8)
            : $todosDentro->take(6);

        return view('pages.guardia.salida', compact('resultados', 'query'));
    }

    /**
     * Confirma la salida de un vehículo que se encontraba dentro.
     */
    public function confirmarSalida(int $id): RedirectResponse
    {
        try {
            $movimiento = $this->controlAccesoService->registrarSalida($id, auth()->id());
            $etiqueta = $movimiento->con_vehiculo ? $movimiento->placa : $movimiento->conductor;

            return back()->with('guardia_toast', "Salida de {$etiqueta} registrada correctamente");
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
}
