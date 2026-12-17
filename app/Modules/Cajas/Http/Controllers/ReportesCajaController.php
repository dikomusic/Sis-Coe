<?php

namespace App\Modules\Cajas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cajas\Services\ReportesCajaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportesCajaController extends Controller
{
    public function __construct(
        protected ReportesCajaService $reportesCajaService
    ) {}

    public function index(Request $request): View
    {
        return view('pages.cajas.reportes', $this->reportesCajaService->generarReporte(
            $request->get('filtro'),
            $request->get('fecha'),
            $request->get('disciplina')
        ));
    }

    public function exportarPdf(Request $request): Response
    {
        $datos = $this->reportesCajaService->generarReporte(
            $request->get('filtro'),
            $request->get('fecha'),
            $request->get('disciplina')
        );

        $pdf = Pdf::loadView('pages.cajas.reportes_pdf', $datos)
            ->setPaper('letter', 'portrait');

        $sufijo = $datos['filtro'] === 'todo' ? 'historico' : ($datos['fecha'] ?? date('Y-m-d'));

        return $pdf->download("arqueo_caja_coe_{$sufijo}.pdf");
    }

    public function exportarExcel(Request $request): Response
    {
        $datos = $this->reportesCajaService->generarReporte(
            $request->get('filtro'),
            $request->get('fecha'),
            $request->get('disciplina')
        );

        $sufijo = $datos['filtro'] === 'todo' ? 'historico' : ($datos['fecha'] ?? date('Y-m-d'));
        $contenido = view('pages.cajas.reportes_excel', $datos)->render();

        return response("\xEF\xBB\xBF" . $contenido, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"arqueo_caja_coe_{$sufijo}.xls\"",
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }
}
