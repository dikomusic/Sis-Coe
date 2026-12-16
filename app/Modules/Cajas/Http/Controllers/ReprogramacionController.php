<?php

namespace App\Modules\Cajas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cajas\DTOs\GuardarReprogramacionDTO;
use App\Modules\Cajas\Http\Requests\GuardarReprogramacionRequest;
use App\Modules\Cajas\Services\OfertaCursosService;
use App\Modules\Cajas\Services\ReprogramacionService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReprogramacionController extends Controller
{
    public function __construct(
        protected ReprogramacionService $reprogramacionService,
        protected OfertaCursosService $ofertaCursosService,
    ) {}

    public function index(): View
    {
        $reprogramaciones = $this->reprogramacionService->listarRecientes(15);
        $oferta = $this->ofertaCursosService->obtenerOfertaVentanilla();

        return view('pages.cajas.reprogramaciones', [
            'reprogramaciones' => $reprogramaciones,
            'horariosActivos'  => $oferta['horarios'],
        ]);
    }

    public function buscarTarjetas(Request $request): JsonResponse
    {
        return response()->json(
            $this->reprogramacionService->buscarTarjetasElegibles((string) $request->get('q', ''))
        );
    }

    public function store(GuardarReprogramacionRequest $request): RedirectResponse
    {
        try {
            $evidenciaPath = $request->file('evidencia')?->store('reprogramaciones', 'public');

            $dto = GuardarReprogramacionDTO::fromRequest(
                $request->validated(),
                $evidenciaPath,
                Auth::id() ?? 1
            );

            $this->reprogramacionService->reprogramarTarjeta($dto);

            $mensaje = match ($dto->tipoReprogramacion) {
                'CAMBIO_TITULAR_HORARIO' => 'Cambio de titular y horario registrado correctamente sobre la tarjeta.',
                'CAMBIO_HORARIO_DOCENTE' => 'Cambio de horario y docente registrado correctamente (único cambio permitido utilizado).',
                default                  => 'Extensión de vigencia registrada correctamente con evidencia y Hoja de Ruta.',
            };

            return back()->with('success', $mensaje);
        } catch (Exception $e) {
            return back()->withInput()->with('error', 'No se pudo reprogramar: ' . $e->getMessage());
        }
    }
}
