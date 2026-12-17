<?php

namespace App\Modules\Cajas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cajas\Contracts\InscripcionRepositoryInterface;
use App\Modules\Cajas\DTOs\CrearInscripcionDTO;
use App\Modules\Cajas\DTOs\GuardarLoteInscripcionDTO;
use App\Modules\Cajas\DTOs\RegistrarParticularDTO;
use App\Modules\Cajas\Http\Requests\ActualizarClienteRequest;
use App\Modules\Cajas\Http\Requests\GuardarInscripcionRequest;
use App\Modules\Cajas\Http\Requests\GuardarLoteInscripcionRequest;
use App\Modules\Cajas\Http\Requests\RegistrarParticularRequest;
use App\Modules\Cajas\Services\CicloPiscinaService;
use App\Modules\Cajas\Services\ClienteVentanillaService;
use App\Modules\Cajas\Services\InscripcionService;
use App\Modules\Cajas\Services\OfertaCursosService;
use App\Modules\Cajas\Services\TarjetaQrService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class VentanillaController extends Controller
{
    public function __construct(
        protected InscripcionRepositoryInterface $inscripcionRepo,
        protected InscripcionService $inscripcionService,
        protected ClienteVentanillaService $clienteVentanillaService,
        protected OfertaCursosService $ofertaCursosService,
        protected TarjetaQrService $qrService,
        protected CicloPiscinaService $cicloPiscinaService,
    ) {}

    public function index(Request $request): View
    {
        $oferta = $this->ofertaCursosService->obtenerOfertaVentanilla();
        $numeroFacturaSugerido = $this->inscripcionRepo->getSiguienteNumeroFactura();

        $personaPreseleccionada = $this->clienteVentanillaService->resolverPreseleccion(
            $request->integer('persona_id') ?: null,
            $request->query('search')
        );

        return view('pages.cajas.ventanilla', [
            'disciplinas'            => $oferta['disciplinas'],
            'horariosTodos'          => $oferta['horarios'],
            'horasDisponibles'       => $oferta['horasDisponibles'],
            'tarifasData'            => $oferta['tarifas'],
            'temporadaActiva'        => $oferta['temporadaActiva'],
            'numeroFacturaSugerido'  => $numeroFacturaSugerido,
            'personaPreseleccionada' => $personaPreseleccionada,
            'cicloPiscinaActivo'     => $this->cicloPiscinaService->obtenerCicloActivoArray(),
            'ciclosPiscina'          => $this->cicloPiscinaService->listarCiclos()->map->toFrontendArray()->values()->all(),
        ]);
    }

    public function buscarPersona(Request $request): JsonResponse
    {
        return response()->json(
            $this->clienteVentanillaService->buscarClientes((string) $request->get('q', ''))
        );
    }

    public function obtenerHorariosPorDisciplina(int $disciplinaId): JsonResponse
    {
        return response()->json(
            $this->ofertaCursosService->obtenerHorariosPorDisciplina($disciplinaId)
        );
    }

    public function registrarParticular(RegistrarParticularRequest $request): JsonResponse
    {
        try {
            $dto = RegistrarParticularDTO::fromRequest($request->validated());
            $personaData = $this->clienteVentanillaService->registrarParticularRapido($dto);

            return response()->json([
                'success' => true,
                'message' => 'Alumno particular registrado correctamente.',
                'persona' => $personaData,
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al registrar alumno particular: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Edición rápida de datos del cliente ahí mismo en Ventanilla (sin perder turnos elegidos).
     */
    public function actualizarClienteRapido(ActualizarClienteRequest $request, int $id): JsonResponse
    {
        try {
            $persona = $this->clienteVentanillaService->actualizarDatosBasicos($id, $request->validated());
            $dto = $this->clienteVentanillaService->construirDTO($persona)->toArray();

            return response()->json([
                'success' => true,
                'message' => "Datos de {$persona->nombre_completo} actualizados correctamente.",
                'persona' => $dto,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo actualizar los datos: ' . $e->getMessage(),
            ], 422);
        }
    }

    public function guardarInscripcion(GuardarInscripcionRequest $request): RedirectResponse
    {
        try {
            $dto = CrearInscripcionDTO::fromRequest($request->validated(), Auth::id());
            $inscripcion = $this->inscripcionService->registrarInscripcion($dto);

            Cache::forget('cajas_stats_' . now()->toDateString());
            Cache::forget('admin_dashboard_stats');

            return redirect()->route('cajas.tarjeta', ['id' => $inscripcion->tarjeta->id])
                ->with('success', "Inscripción {$inscripcion->codigo_inscripcion} registrada exitosamente.");
        } catch (Exception $e) {
            return back()->withInput()->with('error', 'Error al procesar la inscripción: ' . $e->getMessage());
        }
    }

    public function guardarLoteInscripciones(GuardarLoteInscripcionRequest $request): JsonResponse
    {
        try {
            $dto = GuardarLoteInscripcionDTO::fromValidated($request->validated(), Auth::id() ?? 1);
            $resultado = $this->inscripcionService->registrarLoteDesdeDTO($dto);

            Cache::forget('cajas_stats_' . now()->toDateString());
            Cache::forget('admin_dashboard_stats');
            Cache::forget('ventanilla_horarios');

            return response()->json([
                'success' => true,
                'message' => "¡Se registraron {$resultado['total_inscripciones']} inscripciones correctamente!",
                'data'    => $resultado,
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al procesar el lote: ' . $e->getMessage(),
            ], 422);
        }
    }

    public function verTarjeta(int $id): View
    {
        return view('pages.cajas.tarjeta', $this->qrService->obtenerTarjetaParaImpresion($id));
    }
}
