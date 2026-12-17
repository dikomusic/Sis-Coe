<?php

namespace App\Modules\Cajas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cajas\Services\CicloPiscinaService;
use App\Modules\Cajas\Services\HorariosCuposService;
use Illuminate\View\View;

class HorariosCuposController extends Controller
{
    public function __construct(
        protected HorariosCuposService $horariosCuposService,
        protected CicloPiscinaService $cicloPiscinaService
    ) {}

    /**
     * Módulo de Solo Visualización: Mapa Semanal de Horarios, Cupos y Nóminas.
     * Toda creación, edición o configuración de oferta vive en ConfiguracionOfertaController.
     */
    public function index(): View
    {
        $monitor = $this->horariosCuposService->obtenerMonitorHorarios(false);

        return view('pages.cajas.horarios', array_merge($monitor, [
            'cicloPiscinaActivo' => $this->cicloPiscinaService->obtenerCicloActivoArray(),
        ]));
    }
}
