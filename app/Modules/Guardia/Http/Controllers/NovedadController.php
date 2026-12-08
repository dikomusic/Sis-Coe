<?php

namespace App\Modules\Guardia\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Guardia\Contracts\MovimientoRepositoryInterface;
use App\Modules\Guardia\DTOs\GuardarNovedadDTO;
use App\Modules\Guardia\Http\Requests\GuardarNovedadRequest;
use App\Modules\Guardia\Services\BitacoraNovedadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NovedadController extends Controller
{
    public function __construct(
        protected BitacoraNovedadService $novedadService,
        protected MovimientoRepositoryInterface $movimientoRepo,
    ) {}

    public function index(Request $request): View
    {
        $filtros = $request->only(['fecha', 'tipo', 'responsable']);
        $novedades = $this->novedadService->listar($filtros);
        $vehiculosDentro = $this->movimientoRepo->getVehiculosDentro();
        $guardias = User::where('rol', 'GUARDIA')->orderBy('name')->pluck('name');

        return view('pages.guardia.novedades', compact('novedades', 'filtros', 'vehiculosDentro', 'guardias'));
    }

    public function store(GuardarNovedadRequest $request): RedirectResponse
    {
        $dto = GuardarNovedadDTO::fromRequest($request->validated(), auth()->id());
        $this->novedadService->registrar($dto);

        return redirect()
            ->route('guardia.novedades')
            ->with('guardia_toast', 'Novedad registrada correctamente');
    }
}
