<?php

namespace App\Modules\Cajas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cajas\Http\Requests\ActualizarClienteRequest;
use App\Modules\Cajas\Http\Requests\AnularInscripcionRequest;
use App\Modules\Cajas\Http\Requests\ReponerTarjetaRequest;
use App\Modules\Cajas\Services\ClienteVentanillaService;
use App\Modules\Cajas\Services\OfertaCursosService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ClienteCajaController extends Controller
{
    public function __construct(
        protected ClienteVentanillaService $clienteVentanillaService,
        protected OfertaCursosService $ofertaCursosService
    ) {}

    public function index(Request $request): View
    {
        return view('pages.cajas.alumnos.index', $this->clienteVentanillaService->obtenerPadronAlumnos(
            trim((string) $request->get('search', '')),
            (string) $request->get('tipo', 'TODOS'),
            (string) $request->get('orden', 'mas_activos'),
            (string) $request->get('estado', 'TODOS'),
            trim((string) $request->get('disciplina', ''))
        ));
    }

    public function show(int $id): View
    {
        $expediente = $this->clienteVentanillaService->obtenerExpediente($id);
        $oferta = $this->ofertaCursosService->obtenerOfertaVentanilla();

        return view('pages.cajas.alumnos.show', array_merge($expediente, [
            'horariosActivos' => $oferta['horarios'],
        ]));
    }

    public function update(ActualizarClienteRequest $request, int $id): RedirectResponse
    {
        try {
            $persona = $this->clienteVentanillaService->actualizarDatosBasicos($id, $request->validated());

            return back()->with('success', "Datos de {$persona->nombre_completo} actualizados correctamente.");
        } catch (Exception $e) {
            return back()->with('error', 'No se pudo actualizar los datos: ' . $e->getMessage());
        }
    }

    /**
     * Retiro / baja de 1 inscripción con cálculo proporcional por clases asistidas,
     * anulación de factura original y emisión de nueva factura para restantes y/o clases tomadas.
     */
    public function anularInscripcion(AnularInscripcionRequest $request, int $id): RedirectResponse
    {
        try {
            $data = $request->validated();
            $resultado = $this->clienteVentanillaService->anularInscripcionIndividual(
                $id,
                (string) $data['motivo'],
                Auth::id() ?? 1,
                (int) $data['clases_asistidas'],
                isset($data['monto_retenido']) && $data['monto_retenido'] !== '' ? (float) $data['monto_retenido'] : null,
                $data['nueva_factura'] ?? null
            );

            $ins = $resultado['inscripcion'];
            $disc = $ins->horarioCurso?->disciplina?->nombre ?? 'la disciplina';
            $msg = "Retiro procesado en {$disc} ({$resultado['clases_asistidas']}/{$resultado['clases_totales']} cl. asistidas · Devolver Bs. "
                . number_format($resultado['monto_devolver'], 2) . ').';

            if ($resultado['nuevo_comprobante']) {
                $nuevo = $resultado['nuevo_comprobante'];
                $msg .= " Factura {$resultado['comprobante_anulado']} anulada y refacturada en {$nuevo->numero_factura} (Bs. "
                    . number_format((float) $nuevo->total_cobrado, 2) . ').';
            } elseif ($resultado['comprobante_anulado']) {
                $msg .= " Factura {$resultado['comprobante_anulado']} anulada en su totalidad.";
            }

            return back()->with('success', $msg);
        } catch (Exception $e) {
            return back()->with('error', 'No se pudo procesar el retiro: ' . $e->getMessage());
        }
    }

    /**
     * Cobra la reposición / renovación de tarjeta física perdida (Bs. 20.00 oficial COE).
     */
    public function reponerTarjeta(ReponerTarjetaRequest $request, int $id): RedirectResponse
    {
        try {
            $data = $request->validated();
            $res = $this->clienteVentanillaService->reponerTarjetaPerdida(
                $id,
                (string) $data['numero_factura'],
                $data['motivo'] ?? null,
                Auth::id() ?? 1
            );

            return back()->with(
                'success',
                "Reposición de tarjeta {$res['tarjeta']->codigo_tarjeta} registrada por Bs. 20.00 (Comprobante #{$res['comprobante']->numero_factura}). Ya puede reimprimir la tarjeta."
            );
        } catch (Exception $e) {
            return back()->with('error', 'No se pudo registrar la reposición: ' . $e->getMessage());
        }
    }
}
