<?php

namespace App\Modules\Cajas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cajas\DTOs\FiltroHistorialDTO;
use App\Modules\Cajas\Http\Requests\AnularComprobanteRequest;
use App\Modules\Cajas\Http\Requests\CorregirComprobanteRequest;
use App\Modules\Cajas\Services\HistorialCobrosService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HistorialCobrosController extends Controller
{
    public function __construct(
        protected HistorialCobrosService $historialCobrosService
    ) {}

    public function index(Request $request): View
    {
        $filtroDto = FiltroHistorialDTO::fromRequest($request);

        return view('pages.cajas.historial', $this->historialCobrosService->obtenerDatosHistorial($filtroDto));
    }

    public function corregir(CorregirComprobanteRequest $request, int $id): RedirectResponse
    {
        try {
            $comprobante = $this->historialCobrosService->corregirComprobante(
                $id,
                $request->validated('numero_factura'),
                $request->validated('nota'),
                Auth::id() ?? 1
            );

            return back()->with('success', "Comprobante #{$comprobante->numero_factura} actualizado correctamente.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function anular(AnularComprobanteRequest $request, int $id): RedirectResponse
    {
        try {
            $comprobante = $this->historialCobrosService->anularComprobante(
                $id,
                $request->validated('motivo_anulacion'),
                Auth::id() ?? 1
            );

            return back()->with('success', "Comprobante #{$comprobante->numero_factura} anulado. Las inscripciones y tarjetas fueron anuladas y los cupos liberados.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
