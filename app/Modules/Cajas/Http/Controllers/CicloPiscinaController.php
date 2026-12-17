<?php

namespace App\Modules\Cajas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cajas\Http\Requests\GuardarCicloPiscinaRequest;
use App\Modules\Cajas\Services\CicloPiscinaService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class CicloPiscinaController extends Controller
{
    public function __construct(
        protected CicloPiscinaService $cicloPiscinaService
    ) {}

    public function store(GuardarCicloPiscinaRequest $request): RedirectResponse
    {
        try {
            $ciclo = $this->cicloPiscinaService->guardarCiclo(
                $request->validated(),
                Auth::id() ?? 1
            );

            return back()->with(
                'success',
                "Ciclo de piscina guardado: {$ciclo->nombre} ({$ciclo->fecha_inicio->format('d/m/Y')} al {$ciclo->fecha_fin->format('d/m/Y')})."
            );
        } catch (Exception $e) {
            return back()->with('error', 'No se pudo guardar el ciclo de piscina: ' . $e->getMessage());
        }
    }

    public function activar(int $id): RedirectResponse
    {
        try {
            $ciclo = $this->cicloPiscinaService->activarCiclo($id);

            return back()->with(
                'success',
                "Ciclo activo cambiado a {$ciclo->nombre} ({$ciclo->fecha_inicio->format('d/m/Y')} al {$ciclo->fecha_fin->format('d/m/Y')})."
            );
        } catch (Exception $e) {
            return back()->with('error', 'No se pudo activar el ciclo: ' . $e->getMessage());
        }
    }

    public function siguiente(): RedirectResponse
    {
        try {
            $ciclo = $this->cicloPiscinaService->avanzarSiguienteCiclo(Auth::id() ?? 1);

            return back()->with(
                'success',
                "Siguiente ciclo de 4 semanas activado: {$ciclo->nombre} ({$ciclo->fecha_inicio->format('d/m/Y')} al {$ciclo->fecha_fin->format('d/m/Y')})."
            );
        } catch (Exception $e) {
            return back()->with('error', 'No se pudo generar el siguiente ciclo: ' . $e->getMessage());
        }
    }
}
