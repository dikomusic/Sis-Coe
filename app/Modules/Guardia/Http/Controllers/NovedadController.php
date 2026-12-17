<?php

namespace App\Modules\Guardia\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\GuardiaNovedad;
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
        $user = auth()->user();
        $esSalonero = $user?->isGuardiaSalonero() ?? false;

        $filtros = $request->only(['fecha', 'tipo', 'responsable']);
        $novedades = $this->novedadService->listar($filtros);
        $vehiculosDentro = $esSalonero ? collect() : $this->movimientoRepo->getVehiculosDentro();
        $guardias = User::whereIn('rol', ['GUARDIA', 'GUARDIA_SALONERO'])
            ->orderBy('name')
            ->pluck('name');

        return view('pages.guardia.novedades', compact('novedades', 'filtros', 'vehiculosDentro', 'guardias', 'esSalonero'));
    }

    public function store(GuardarNovedadRequest $request): RedirectResponse
    {
        $user = auth()->user();
        $datos = $request->validated();

        if ($user?->isGuardiaSalonero()) {
            $datos['vehiculo_placa'] = null;
        }

        $dto = GuardarNovedadDTO::fromRequest($datos, $user?->id, $request->file('foto_archivo'));
        $this->novedadService->registrar($dto);

        return redirect()
            ->route('guardia.novedades')
            ->with('guardia_toast', 'Novedad registrada correctamente');
    }

    public function vaciar(Request $request): RedirectResponse
    {
        $alcance = $request->validate([
            'alcance' => 'required|in:solo_fotos,antiguos_30,todas',
        ])['alcance'];

        $limite = now()->subDays(30);

        if ($alcance === 'solo_fotos') {
            $afectadas = GuardiaNovedad::whereNotNull('foto_comprimida')
                ->where('fecha_registro', '<', $limite)
                ->update(['foto_comprimida' => null]);

            return redirect()
                ->route('guardia.novedades')
                ->with('guardia_toast', "Se liberaron {$afectadas} fotografías de novedades mayores a 30 días");
        }

        $query = $alcance === 'antiguos_30'
            ? GuardiaNovedad::where('fecha_registro', '<', $limite)
            : GuardiaNovedad::query();

        $eliminadas = $query->delete();

        return redirect()
            ->route('guardia.novedades')
            ->with('guardia_toast', "Se eliminaron {$eliminadas} novedades de la base de datos");
    }
}
