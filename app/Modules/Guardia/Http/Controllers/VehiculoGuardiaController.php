<?php

namespace App\Modules\Guardia\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Grado;
use App\Modules\Guardia\DTOs\GuardarVehiculoDTO;
use App\Modules\Guardia\Http\Requests\GuardarVehiculoRequest;
use App\Modules\Guardia\Services\VehiculoGuardiaService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehiculoGuardiaController extends Controller
{
    public function __construct(
        protected VehiculoGuardiaService $vehiculoService
    ) {}

    public function index(Request $request): View
    {
        $query = trim((string) $request->get('q', ''));
        $vehiculos = $this->vehiculoService->listar($query);
        $grados = Grado::orderBy('id')->get();

        return view('pages.guardia.gestion', compact('vehiculos', 'query', 'grados'));
    }

    public function store(GuardarVehiculoRequest $request): RedirectResponse
    {
        try {
            $dto = GuardarVehiculoDTO::fromRequest($request->validated());
            $vehiculo = $this->vehiculoService->registrar($dto);

            return redirect()
                ->route('guardia.gestion')
                ->with('guardia_toast', "Vehículo {$vehiculo->placa} registrado");
        } catch (Exception $e) {
            return back()
                ->withInput()
                ->with('guardia_error', $e->getMessage());
        }
    }

    public function update(GuardarVehiculoRequest $request, int $id): RedirectResponse
    {
        try {
            $dto = GuardarVehiculoDTO::fromRequest($request->validated());
            $vehiculo = $this->vehiculoService->actualizar($id, $dto);

            return redirect()
                ->route('guardia.gestion')
                ->with('guardia_toast', "Vehículo {$vehiculo->placa} actualizado");
        } catch (Exception $e) {
            return back()
                ->withInput()
                ->with('guardia_error', $e->getMessage());
        }
    }
}
