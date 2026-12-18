<?php

namespace App\Modules\Carnetizacion\Http\Controllers\Credenciales;

use App\Http\Controllers\Controller;
use App\Models\Credencial;
use App\Modules\Carnetizacion\Actions\Credenciales\GenerarPdfCredenciales;
use App\Modules\Carnetizacion\Exceptions\ReglaDeNegocioException;
use App\Modules\Carnetizacion\Http\Requests\ImprimirLoteCredencialesRequest;
use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * PDF CR80 listo para impresoras de tarjetas (Zebra).
 */
class ImpresionCredencialController extends Controller
{
    public function __construct(private GenerarPdfCredenciales $generar) {}

    public function show(Request $request, Credencial $credencial): Response
    {
        $numero = CatalogosCarnetizacion::numeroCredencial($credencial->id);

        return $this->responder($request, collect([$credencial]), "credencial-{$numero}.pdf");
    }

    public function lote(ImprimirLoteCredencialesRequest $request): Response
    {
        $ids = array_map('intval', $request->validated('ids'));

        $credenciales = Credencial::whereIn('id', $ids)
            ->get()
            ->sortBy(fn ($c) => array_search($c->id, $ids, true))
            ->values();

        return $this->responder($request, $credenciales, 'credenciales-'.now()->format('Ymd-His').'.pdf');
    }

    /** @param Collection<int, Credencial> $credenciales */
    private function responder(Request $request, Collection $credenciales, string $archivo): Response
    {
        $lados = $request->validate(['lados' => ['nullable', Rule::in(GenerarPdfCredenciales::LADOS)]])['lados'] ?? 'ambos';

        try {
            $pdf = $this->generar->handle($credenciales, $lados);
        } catch (ReglaDeNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $request->boolean('descargar') ? $pdf->download($archivo) : $pdf->stream($archivo);
    }
}
