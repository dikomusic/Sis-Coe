<?php

namespace App\Modules\Cajas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cajas\Services\CicloPiscinaService;
use App\Modules\Cajas\Services\HorariosCuposService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class HorariosCuposController extends Controller
{
    public function __construct(
        protected HorariosCuposService $horariosCuposService,
        protected CicloPiscinaService $cicloPiscinaService
    ) {}

    /**
     * Módulo de Solo Visualización: Mapa Semanal de Horarios, Cupos, Afiche PNG y Nóminas.
     */
    public function index(): View
    {
        $monitor = $this->horariosCuposService->obtenerMonitorHorarios(false, true);

        return view('pages.cajas.horarios', array_merge($monitor, [
            'cicloPiscinaActivo' => $this->cicloPiscinaService->obtenerCicloActivoArray(),
        ]));
    }

    /**
     * API AJAX bajo demanda: devuelve la nómina detallada de alumnos de un turno.
     */
    public function nominaTurno(int $id): JsonResponse
    {
        return response()->json($this->horariosCuposService->obtenerNominaTurno($id));
    }
}
