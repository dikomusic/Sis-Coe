<?php

namespace App\Modules\Cajas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cajas\Http\Requests\ActualizarHorarioRequest;
use App\Modules\Cajas\Http\Requests\CambiarTemporadaRequest;
use App\Modules\Cajas\Http\Requests\GuardarHorarioRequest;
use App\Modules\Cajas\Services\CicloPiscinaService;
use App\Modules\Cajas\Services\HorariosCuposService;
use App\Modules\Cajas\Services\ProfesoresDisciplinasService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ConfiguracionOfertaController extends Controller
{
    public function __construct(
        protected HorariosCuposService $horariosCuposService,
        protected ProfesoresDisciplinasService $profesoresDisciplinasService,
        protected CicloPiscinaService $cicloPiscinaService
    ) {}

    /**
     * Centro unificado de Configuración de Oferta (4 submódulos):
     * 1. Turnos y Horarios (CRUD + Temporada)
     * 2. Profesores (Lista + CRUD + Anti-duplicados)
     * 3. Ciclo Piscina (4 Semanas)
     * 4. Disciplinas y Tarifas (Consulta Cajero · CRUD Admin)
     */
    public function index(): View
    {
        $esAdmin = (bool) auth()->user()?->isAdmin();
        $monitor = $this->horariosCuposService->obtenerMonitorHorarios(true, false);
        $directorio = $this->profesoresDisciplinasService->obtenerDirectorio(
            $esAdmin,
            $monitor['todosTurnos'],
            $monitor['temporadaActiva']
        );

        return view('pages.cajas.configuracion', array_merge($monitor, [
            'esAdmin'             => $esAdmin,
            'profesores'          => $directorio['profesores'],
            'disciplinasCatalogo' => $directorio['disciplinas'],
            'areasDisponibles'    => $directorio['areasDisponibles'],
            'resumenCatalogo'     => $directorio['resumen'],
            'cicloPiscinaActivo'  => $this->cicloPiscinaService->obtenerCicloActivoArray(),
            'ciclosPiscina'       => $this->cicloPiscinaService->listarCiclos()->map->toFrontendArray()->values()->all(),
        ]));
    }

    public function cambiarTemporada(CambiarTemporadaRequest $request): RedirectResponse
    {
        $temporada = $this->horariosCuposService->cambiarTemporada($request->validated('temporada'));

        return redirect()
            ->route('cajas.configuracion', ['tab' => 'horarios'])
            ->with('success', "Temporada de horarios cambiada a: {$temporada}");
    }

    public function store(GuardarHorarioRequest $request): RedirectResponse
    {
        try {
            $this->horariosCuposService->crearHorario($request->validated());

            return redirect()
                ->route('cajas.configuracion', ['tab' => 'horarios'])
                ->with('success', 'Nuevo horario / curso creado correctamente.');
        } catch (Exception $e) {
            return redirect()
                ->route('cajas.configuracion', ['tab' => 'horarios'])
                ->with('error', 'No se pudo crear el horario: ' . $e->getMessage());
        }
    }

    public function update(ActualizarHorarioRequest $request, int $id): RedirectResponse
    {
        try {
            $this->horariosCuposService->actualizarHorario($id, $request->validated());

            return redirect()
                ->route('cajas.configuracion', ['tab' => 'horarios'])
                ->with('success', 'Horario / curso actualizado correctamente.');
        } catch (Exception $e) {
            return redirect()
                ->route('cajas.configuracion', ['tab' => 'horarios'])
                ->with('error', 'No se pudo actualizar el horario: ' . $e->getMessage());
        }
    }

    public function destroy(int $id): RedirectResponse
    {
        try {
            $res = $this->horariosCuposService->eliminarHorario($id);

            return redirect()
                ->route('cajas.configuracion', ['tab' => 'horarios'])
                ->with('success', $res['mensaje']);
        } catch (Exception $e) {
            return redirect()
                ->route('cajas.configuracion', ['tab' => 'horarios'])
                ->with('error', $e->getMessage());
        }
    }
}
