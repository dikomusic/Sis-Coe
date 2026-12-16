<?php

namespace App\Modules\Cajas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cajas\Http\Requests\ActualizarDisciplinaRequest;
use App\Modules\Cajas\Http\Requests\ActualizarProfesorRequest;
use App\Modules\Cajas\Http\Requests\GuardarDisciplinaRequest;
use App\Modules\Cajas\Http\Requests\GuardarProfesorRequest;
use App\Modules\Cajas\Services\ProfesoresDisciplinasService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfesoresDisciplinasController extends Controller
{
    public function __construct(
        protected ProfesoresDisciplinasService $service
    ) {}

    /**
     * Redirige al centro de Configuración de Oferta (pestaña Profesores o Disciplinas).
     */
    public function index(Request $request): RedirectResponse
    {
        $tab = $request->query('tab') === 'disciplinas' ? 'disciplinas' : 'profesores';

        return redirect()->route('cajas.configuracion', ['tab' => $tab]);
    }

    /**
     * Registrar nuevo profesor (CAJERO y ADMIN).
     */
    public function storeProfesor(GuardarProfesorRequest $request): RedirectResponse
    {
        try {
            $profesor = $this->service->crearProfesor($request->validated());

            return redirect()
                ->route('cajas.configuracion', ['tab' => 'profesores'])
                ->with('success', "Profesor {$profesor->nombre_completo} registrado en el área {$profesor->especialidad}.");
        } catch (Exception $e) {
            return redirect()
                ->route('cajas.configuracion', ['tab' => 'profesores'])
                ->with('error', 'No se pudo registrar al profesor: ' . $e->getMessage());
        }
    }

    /**
     * Actualizar profesor existente (CAJERO y ADMIN).
     */
    public function updateProfesor(ActualizarProfesorRequest $request, int $id): RedirectResponse
    {
        try {
            $profesor = $this->service->actualizarProfesor($id, $request->validated());

            return redirect()
                ->route('cajas.configuracion', ['tab' => 'profesores'])
                ->with('success', "Datos del profesor {$profesor->nombre_completo} actualizados correctamente.");
        } catch (Exception $e) {
            return redirect()
                ->route('cajas.configuracion', ['tab' => 'profesores'])
                ->with('error', 'No se pudo actualizar al profesor: ' . $e->getMessage());
        }
    }

    /**
     * Registrar nueva disciplina deportiva (SOLO ADMIN / Gerencia).
     */
    public function storeDisciplina(GuardarDisciplinaRequest $request): RedirectResponse
    {
        try {
            $disciplina = $this->service->crearDisciplina($request->validated());

            return redirect()
                ->route('cajas.configuracion', ['tab' => 'disciplinas'])
                ->with('success', "Disciplina {$disciplina->nombre} creada correctamente.");
        } catch (Exception $e) {
            return redirect()
                ->route('cajas.configuracion', ['tab' => 'disciplinas'])
                ->with('error', 'No se pudo registrar la disciplina: ' . $e->getMessage());
        }
    }

    /**
     * Actualizar disciplina deportiva existente (SOLO ADMIN / Gerencia).
     */
    public function updateDisciplina(ActualizarDisciplinaRequest $request, int $id): RedirectResponse
    {
        try {
            $disciplina = $this->service->actualizarDisciplina($id, $request->validated());

            return redirect()
                ->route('cajas.configuracion', ['tab' => 'disciplinas'])
                ->with('success', "Disciplina {$disciplina->nombre} actualizada correctamente.");
        } catch (Exception $e) {
            return redirect()
                ->route('cajas.configuracion', ['tab' => 'disciplinas'])
                ->with('error', 'No se pudo actualizar la disciplina: ' . $e->getMessage());
        }
    }
}
