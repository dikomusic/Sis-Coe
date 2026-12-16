<?php

namespace App\Modules\Credenciales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Credencial;
use App\Modules\Credenciales\Contracts\CredencialRepositoryInterface;
use App\Modules\Credenciales\Http\Requests\ActualizarCredencialRequest;
use App\Modules\Credenciales\Http\Requests\GuardarCredencialRequest;
use App\Modules\Credenciales\Services\CredencialService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CredencialController extends Controller
{
    public function __construct(
        protected CredencialRepositoryInterface $credencialRepo,
        protected CredencialService $credencialService
    ) {}

    public function create(string $tipo, int $id): View
    {
        $datos = $this->credencialService->obtenerDatosCreacion($tipo, $id);

        return view('pages.credenciales.create', [
            'model'        => $datos['model'],
            'credenciales' => $datos['credenciales'],
            'tipo'         => $tipo,
            'id'           => $id,
        ]);
    }

    public function store(GuardarCredencialRequest $request, string $tipo, int $id): RedirectResponse
    {
        $this->credencialService->emitirCredencial(
            $tipo,
            $id,
            $request->validated(),
            $request->file('imagen_frontal'),
            $request->file('imagen_trasera')
        );

        return back()->with('success', 'Credencial emitida correctamente.');
    }

    public function imprimir(string $tipo, int $id): View|RedirectResponse
    {
        $datos = $this->credencialService->obtenerDatosImpresion($tipo, $id);

        if (!$datos['credencial']) {
            return back()->with('error', 'Esta persona no tiene una credencial emitida.');
        }

        return view('pages.credenciales.imprimir', [
            'model'      => $datos['model'],
            'credencial' => $datos['credencial'],
            'tipo'       => $tipo,
        ]);
    }

    public function edit(string $tipo, int $id, Credencial $credencial): View
    {
        $model = $this->credencialService->obtenerEntidad($tipo, $id);

        return view('pages.credenciales.edit', compact('model', 'credencial', 'tipo', 'id'));
    }

    public function update(ActualizarCredencialRequest $request, string $tipo, int $id, Credencial $credencial): RedirectResponse
    {
        $datos = $request->validated();
        $this->credencialRepo->actualizar($credencial->id, [
            'estado'            => $datos['estado'],
            'estado_credencial' => $datos['estado_credencial'],
        ]);

        return redirect()->route('credenciales.create', ['tipo' => $tipo, 'id' => $id])
            ->with('success', 'Estado de la credencial actualizado.');
    }
}
