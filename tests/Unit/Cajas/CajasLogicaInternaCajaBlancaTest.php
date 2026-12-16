<?php

namespace Tests\Unit\Cajas;

use App\Http\Middleware\CheckRole;
use App\Models\BeneficiarioTitular;
use App\Models\ComprobantePago;
use App\Models\HorarioCurso;
use App\Models\Inscripcion;
use App\Models\Instructor;
use App\Models\Parentesco;
use App\Models\Persona;
use App\Models\SocioTitular;
use App\Models\Tarifa;
use App\Models\TarjetaInscripcion;
use App\Models\User;
use App\Modules\Cajas\DTOs\GuardarReprogramacionDTO;
use App\Modules\Cajas\Services\HistorialCobrosService;
use App\Modules\Cajas\Services\HorariosCuposService;
use App\Modules\Cajas\Services\InscripcionService;
use App\Modules\Cajas\Services\ReportesCajaService;
use App\Modules\Cajas\Services\ReprogramacionService;
use Exception;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Pruebas Unitarias de Caja Blanca (Estructurales) sobre la lógica interna de SISCOE:
 * - Cobertura de ramas (if/else), excepciones, rollbacks transaccionales, valores límite y modelos NDB.
 */
class CajasLogicaInternaCajaBlancaTest extends TestCase
{
    use DatabaseTransactions;

    protected function obtenerUsuario(string $rol): User
    {
        return User::where('rol', $rol)->first() ?? User::factory()->create(['rol' => $rol]);
    }

    /**
     * CB-01: Normalización interna en Persona::booted() (UTF-8 MAYÚSCULAS, CI opcional y tipo_persona).
     */
    public function test_cb01_persona_normaliza_utf8_mayusculas_y_placeholders_de_ci(): void
    {
        $placeholders = ['', 'SN', 'S/N', 's/ci', 'SIN CI', '-', '0', 'n/a'];

        foreach ($placeholders as $idx => $placeholder) {
            $persona = Persona::create([
                'nombres'      => "josé maría {$idx}",
                'paterno'      => 'peña',
                'materno'      => 'ñuflo',
                'ci'           => $placeholder,
                'tipo_persona' => 'socio_titular',
            ]);

            $this->assertEquals("JOSÉ MARÍA {$idx}", $persona->nombres);
            $this->assertEquals('PEÑA', $persona->paterno);
            $this->assertEquals('ÑUFLO', $persona->materno);
            $this->assertNull($persona->ci, "El placeholder '{$placeholder}' debió guardarse como NULL.");
            $this->assertEquals('S/CI', $persona->ci_completo);
            $this->assertEquals('SOCIO', $persona->tipo_persona);
        }
    }

    /**
     * CB-02: Atomicidad de transacción en InscripcionService::registrarLoteInscripciones (rollback total)
     * y rama EXONERADO cuando total == Bs. 0.00.
     */
    public function test_cb02_inscripcion_lote_hace_rollback_si_falla_segundo_item_y_marca_exonerado_en_cero(): void
    {
        $service = app(InscripcionService::class);
        $cajero = $this->obtenerUsuario('CAJERO');
        $alumno = Persona::create(['nombres' => 'LUCAS', 'paterno' => 'ROLLBACK', 'tipo_persona' => 'PARTICULAR']);

        $horario = HorarioCurso::where('activo', true)->where('dias_resumen', '!=', 'HORARIO LIBRE')->firstOrFail();
        $tarifa = Tarifa::where('activo', true)
            ->whereHas('modalidad', fn($q) => $q->where('disciplina_id', $horario->disciplina_id))
            ->firstOrFail();

        $comprobantesAntes = ComprobantePago::count();
        $inscripcionesAntes = Inscripcion::count();
        $tarjetasAntes = TarjetaInscripcion::count();

        // Lote de 2 ítems donde el 2do tiene fecha_fin < fecha_inicio -> debe lanzar Exception y revertir el 1ro
        $lanzoExcepcion = false;
        try {
            $service->registrarLoteInscripciones([
                [
                    'persona_id'       => $alumno->id,
                    'horario_curso_id' => $horario->id,
                    'tarifa_id'        => $tarifa->id,
                    'fecha_inicio'     => '2026-12-10',
                    'fecha_fin'        => '2027-01-08',
                    'importe_base'     => 120,
                ],
                [
                    'persona_id'       => $alumno->id,
                    'horario_curso_id' => $horario->id,
                    'tarifa_id'        => $tarifa->id,
                    'fecha_inicio'     => '2026-12-10',
                    'fecha_fin'        => '2026-12-01', // Inválida: anterior al inicio
                    'importe_base'     => 120,
                ],
            ], $cajero->id, 'CB02-ROLLBACK');
        } catch (Exception $e) {
            $lanzoExcepcion = true;
            $this->assertStringContainsString('no puede ser anterior', $e->getMessage());
        }

        $this->assertTrue($lanzoExcepcion);
        $this->assertEquals($comprobantesAntes, ComprobantePago::count());
        $this->assertEquals($inscripcionesAntes, Inscripcion::count());
        $this->assertEquals($tarjetasAntes, TarjetaInscripcion::count());

        // Rama EXONERADO: descuento 100% -> total 0.00 -> fuerza tipo_comprobante = EXONERADO
        $res = $service->registrarLoteInscripciones([
            [
                'persona_id'           => $alumno->id,
                'horario_curso_id'     => $horario->id,
                'tarifa_id'            => $tarifa->id,
                'fecha_inicio'         => '2026-12-10',
                'fecha_fin'            => '2026-12-10',
                'descuento_porcentaje' => 100,
                'tipo_beneficio'       => 'SOCIO',
            ],
        ], $cajero->id, 'REC-CB02-EXON');

        $comprobante = ComprobantePago::findOrFail($res['comprobante_id']);
        $this->assertEquals(0.0, (float) $comprobante->total_cobrado);
        $this->assertEquals('EXONERADO', $comprobante->tipo_comprobante);

        // Rama Integridad Server-Side: aunque el cliente intente manipular importe_base = 1, cobra tarifa oficial BD
        $resReal = $service->registrarLoteInscripciones([
            [
                'persona_id'       => $alumno->id,
                'horario_curso_id' => $horario->id,
                'tarifa_id'        => $tarifa->id,
                'fecha_inicio'     => '2026-12-10',
                'fecha_fin'        => '2027-01-08',
                'importe_base'     => 1.00,
            ],
        ], $cajero->id, 'FAC-CB02-REAL');

        $this->assertEquals(round((float) $tarifa->costo, 2), (float) $resReal['total_cobrado']);
    }

    /**
     * CB-03: Ramas internas de HistorialCobrosService (auditoría de corrección, motivo vacío, doble anulación y bloqueo de corrección sobre ANULADO).
     */
    public function test_cb03_historial_service_valida_auditoria_y_bloquea_doble_anulacion(): void
    {
        $insService = app(InscripcionService::class);
        $histService = app(HistorialCobrosService::class);
        $cajero = $this->obtenerUsuario('CAJERO');
        $alumno = Persona::create(['nombres' => 'SOFIA', 'paterno' => 'HISTORIAL', 'tipo_persona' => 'PARTICULAR']);

        $horario = HorarioCurso::where('activo', true)->where('dias_resumen', '!=', 'HORARIO LIBRE')->firstOrFail();
        $tarifa = Tarifa::where('activo', true)
            ->whereHas('modalidad', fn($q) => $q->where('disciplina_id', $horario->disciplina_id))
            ->firstOrFail();

        $lote = $insService->registrarLoteInscripciones([[
            'persona_id'       => $alumno->id,
            'horario_curso_id' => $horario->id,
            'tarifa_id'        => $tarifa->id,
            'fecha_inicio'     => now()->toDateString(),
            'fecha_fin'        => now()->addDays(15)->toDateString(),
        ]], $cajero->id, 'FAC-OLD-01');

        $comp = ComprobantePago::findOrFail($lote['comprobante_id']);

        // 1. Corrección auditada: cambia número de factura -> debe dejar huella en observacion
        $corregido = $histService->corregirComprobante($comp->id, 'fac-new-02', 'Error de tipeo', $cajero->id);
        $this->assertEquals('FAC-NEW-02', $corregido->numero_factura);
        $this->assertStringContainsString('FAC-OLD-01 -> FAC-NEW-02', (string) $corregido->observacion);
        $this->assertStringContainsString('Error de tipeo', (string) $corregido->observacion);

        // 2. Anulación con motivo vacío debe lanzar Exception
        try {
            $histService->anularComprobante($comp->id, '   ', $cajero->id);
            $this->fail('Debió lanzar excepción por motivo de anulación vacío.');
        } catch (Exception $e) {
            $this->assertStringContainsString('motivo de la anulación', $e->getMessage());
        }

        // 3. Anulación válida pasa comprobante, inscripción y tarjeta a ANULADO/ANULADA
        $anulado = $histService->anularComprobante($comp->id, 'Cliente solicitó devolución', $cajero->id);
        $this->assertEquals('ANULADO', $anulado->estado);
        $this->assertEquals('ANULADA', $anulado->detalles->first()->inscripcion->estado);
        $this->assertEquals('ANULADA', $anulado->detalles->first()->inscripcion->tarjeta->estado);

        // 4. Doble anulación bloqueada
        try {
            $histService->anularComprobante($comp->id, 'Segundo intento', $cajero->id);
            $this->fail('Debió bloquear doble anulación.');
        } catch (Exception $e) {
            $this->assertStringContainsString('ya se encuentra anulado', $e->getMessage());
        }

        // 5. Corregir comprobante ya ANULADO bloqueado
        try {
            $histService->corregirComprobante($comp->id, 'FAC-999', 'Intento inválido', $cajero->id);
            $this->fail('Debió bloquear corrección sobre comprobante anulado.');
        } catch (Exception $e) {
            $this->assertStringContainsString('ya fue ANULADO', $e->getMessage());
        }
    }

    /**
     * CB-04: Ramas internas de ReprogramacionService (bloqueo por asistencias >= 1, tarjeta anulada, fecha menor y extensión válida).
     */
    public function test_cb04_reprogramacion_service_bloquea_cambio_titular_con_asistencias_y_permite_extension(): void
    {
        $insService = app(InscripcionService::class);
        $repService = app(ReprogramacionService::class);
        $cajero = $this->obtenerUsuario('CAJERO');

        $alumno1 = Persona::create(['nombres' => 'PEDRO', 'paterno' => 'UNO', 'tipo_persona' => 'PARTICULAR']);
        $alumno2 = Persona::create(['nombres' => 'MARIA', 'paterno' => 'DOS', 'tipo_persona' => 'PARTICULAR']);

        $horarios = HorarioCurso::where('activo', true)->where('dias_resumen', '!=', 'HORARIO LIBRE')->take(2)->get();
        $tarifa = Tarifa::where('activo', true)
            ->whereHas('modalidad', fn($q) => $q->where('disciplina_id', $horarios[0]->disciplina_id))
            ->firstOrFail();

        $lote = $insService->registrarLoteInscripciones([[
            'persona_id'       => $alumno1->id,
            'horario_curso_id' => $horarios[0]->id,
            'tarifa_id'        => $tarifa->id,
            'fecha_inicio'     => '2026-12-01',
            'fecha_fin'        => '2026-12-25',
            'importe_base'     => 160,
        ]], $cajero->id, 'CB04-REP');

        $tarjeta = TarjetaInscripcion::findOrFail($lote['tarjetas'][0]['tarjeta_id']);

        // Rama 1: Con 1 asistencia utilizada -> debe bloquear CAMBIO_TITULAR_HORARIO
        $tarjeta->update(['asistencias_utilizadas' => 1]);
        try {
            $repService->reprogramarTarjeta(new GuardarReprogramacionDTO(
                tarjetaInscripcionId: $tarjeta->id,
                tipoReprogramacion: 'CAMBIO_TITULAR_HORARIO',
                nuevaFechaVencimiento: '2026-12-30',
                motivo: 'Intento con asistencia ya registrada',
                hojaRuta: 'HR-CB04-01',
                autorizadoPor: 'GERENCIA COE',
                evidenciaArchivo: 'reprogramaciones/test.pdf',
                nuevoTitularId: $alumno2->id,
                nuevoHorarioId: $horarios[1]->id,
                usuarioId: $cajero->id,
            ));
            $this->fail('Debió rechazar el cambio de titular porque asistencias_utilizadas == 1.');
        } catch (Exception $e) {
            $this->assertStringContainsString('0 asistencias utilizadas', $e->getMessage());
        }

        // Rama 2: EXTENSION_FECHA con fecha anterior o igual -> debe rechazar (para EXTENSION_FECHA exige estrictamente posterior)
        try {
            $repService->reprogramarTarjeta(new GuardarReprogramacionDTO(
                tarjetaInscripcionId: $tarjeta->id,
                tipoReprogramacion: 'EXTENSION_FECHA',
                nuevaFechaVencimiento: '2026-12-20',
                motivo: 'Fecha inválida',
                hojaRuta: 'HR-CB04-02',
                autorizadoPor: 'GERENCIA COE',
                evidenciaArchivo: 'reprogramaciones/test.pdf',
                usuarioId: $cajero->id,
            ));
            $this->fail('Debió rechazar una extensión con fecha anterior.');
        } catch (Exception $e) {
            $this->assertStringContainsString('posterior', $e->getMessage());
        }

        // Rama 3: EXTENSION_FECHA válida -> actualiza tarjeta e inscripción a 2027-01-10
        $rep = $repService->reprogramarTarjeta(new GuardarReprogramacionDTO(
            tarjetaInscripcionId: $tarjeta->id,
            tipoReprogramacion: 'EXTENSION_FECHA',
            nuevaFechaVencimiento: '2027-01-10',
            motivo: 'Certificado médico aprobado por gerencia',
            hojaRuta: 'HR-CB04-03',
            autorizadoPor: 'GERENCIA COE',
            evidenciaArchivo: 'reprogramaciones/certificado.pdf',
            usuarioId: $cajero->id,
        ));

        $tarjeta->refresh();
        $this->assertEquals('EXTENSION_FECHA', $rep->tipo_reprogramacion);
        $this->assertEquals('2027-01-10', $tarjeta->fecha_vencimiento->toDateString());
        $this->assertEquals('2027-01-10', $tarjeta->inscripcion->fecha_fin->toDateString());

        // Rama 4: Tarjeta ANULADA no puede reprogramarse
        $tarjeta->update(['estado' => 'ANULADA']);
        try {
            $repService->reprogramarTarjeta(new GuardarReprogramacionDTO(
                tarjetaInscripcionId: $tarjeta->id,
                tipoReprogramacion: 'EXTENSION_FECHA',
                nuevaFechaVencimiento: '2027-02-01',
                motivo: 'Intento sobre anulada',
                hojaRuta: 'HR-CB04-04',
                autorizadoPor: 'GERENCIA COE',
                evidenciaArchivo: 'reprogramaciones/test.pdf',
                usuarioId: $cajero->id,
            ));
            $this->fail('Debió bloquear reprogramación sobre tarjeta ANULADA.');
        } catch (Exception $e) {
            $this->assertStringContainsString('ANULADA', $e->getMessage());
        }
    }

    /**
     * CB-05: ReportesCajaService separa Facturas Externas vs Recibos Internos, excluye ANULADOS y maneja días vacíos.
     */
    public function test_cb05_reportes_service_separa_facturas_recibos_y_excluye_anulados(): void
    {
        $insService = app(InscripcionService::class);
        $histService = app(HistorialCobrosService::class);
        $repService = app(ReportesCajaService::class);
        $cajero = $this->obtenerUsuario('CAJERO');
        $alumno = Persona::create(['nombres' => 'ELENA', 'paterno' => 'ARQUEO', 'tipo_persona' => 'PARTICULAR']);

        // 1. Fecha vacía (sin pagos) -> totales 0 y facturas null
        $vacio = $repService->generarReporte('dia', '2001-01-01', null);
        $this->assertEquals(0.0, $vacio['totalRecaudado']);
        $this->assertEquals(0.0, $vacio['totalFacturado']);
        $this->assertEquals(0.0, $vacio['totalRecibosInternos']);
        $this->assertNull($vacio['primeraFactura']);
        $this->assertNull($vacio['ultimaFactura']);

        // 2. Poblar una fecha aislada (2025-05-15) con 1 FACTURA EXTERNA, 1 RECIBO INTERNO y 1 ANULADO
        $fechaAislada = '2025-05-15';
        $horario = HorarioCurso::where('activo', true)->where('dias_resumen', '!=', 'HORARIO LIBRE')->firstOrFail();
        $tarifa = Tarifa::where('activo', true)
            ->where('precio', '>', 0)
            ->whereHas('modalidad', fn($q) => $q->where('disciplina_id', $horario->disciplina_id))
            ->firstOrFail();
        $costo = round((float) $tarifa->costo, 2);

        $c1Id = $insService->registrarLoteInscripciones([[
            'persona_id' => $alumno->id, 'horario_curso_id' => $horario->id, 'tarifa_id' => $tarifa->id,
            'fecha_inicio' => $fechaAislada, 'fecha_fin' => '2025-06-15',
        ]], $cajero->id, 'CB05-001')['comprobante_id'];

        $c2Id = $insService->registrarLoteInscripciones([[
            'persona_id' => $alumno->id, 'horario_curso_id' => $horario->id, 'tarifa_id' => $tarifa->id,
            'fecha_inicio' => $fechaAislada, 'fecha_fin' => '2025-06-15',
        ]], $cajero->id, 'REC-CB05-002')['comprobante_id'];

        $c3Id = $insService->registrarLoteInscripciones([[
            'persona_id' => $alumno->id, 'horario_curso_id' => $horario->id, 'tarifa_id' => $tarifa->id,
            'fecha_inicio' => $fechaAislada, 'fecha_fin' => '2025-06-15',
        ]], $cajero->id, 'CB05-003')['comprobante_id'];

        $histService->anularComprobante($c3Id, 'Prueba exclusión en arqueo', $cajero->id);

        ComprobantePago::whereIn('id', [$c1Id, $c2Id, $c3Id])->update(['fecha_pago' => $fechaAislada . ' 10:30:00']);

        $reporte = $repService->generarReporte('dia', $fechaAislada, null);
        $this->assertEquals(round($costo * 2, 2), $reporte['totalRecaudado']);
        $this->assertEquals($costo, $reporte['totalFacturado']);
        $this->assertEquals($costo, $reporte['totalRecibosInternos']);
        $this->assertEquals(2, $reporte['totalComprobantesEmitidos']);
        $this->assertEquals(1, $reporte['totalAnuladosCount']);
        $this->assertEquals($costo, $reporte['totalAnuladosMonto']);
    }

    /**
     * CB-06: HorariosCuposService::parsearDiasSemana() y relación pivote NDB Instructor::horarios().
     */
    public function test_cb06_parseo_dias_semana_y_relacion_pivote_instructor(): void
    {
        $service = app(HorariosCuposService::class);
        $method = new ReflectionMethod(HorariosCuposService::class, 'parsearDiasSemana');
        $method->setAccessible(true);

        $this->assertEquals([1, 2, 3, 4, 5, 6, 7], $method->invoke($service, 'HORARIO LIBRE'));
        $this->assertEquals([1, 2, 3, 4, 5], $method->invoke($service, 'LUNES A VIERNES'));
        $this->assertEquals([2, 3, 4, 5], $method->invoke($service, 'MARTES A VIERNES'));
        $this->assertEquals([6], $method->invoke($service, 'SABADOS'));
        $this->assertEquals([1, 3, 5], $method->invoke($service, 'LUN, MIE y VIE'));

        // Verificar que Instructor::horarios() consulta la pivote horario_instructores sin error SQL
        $instructor = Instructor::with('horarios')->first();
        $this->assertNotNull($instructor);
        $this->assertIsIterable($instructor->horarios);
    }

    /**
     * CB-07: CheckRole middleware + valores límite de edad (24 vs 25 años en hijos, 40 en cónyuge).
     */
    public function test_cb07_middleware_check_role_y_limite_edad_25_anos_beneficiarios(): void
    {
        // 1. Prueba directa de rama interna en CheckRole
        $middleware = new CheckRole();
        $cajero = $this->obtenerUsuario('CAJERO');
        $request = Request::create('/cajas/profesores', 'POST');
        $request->setUserResolver(fn() => $cajero);

        $response = $middleware->handle($request, fn() => response('OK', 200), 'ADMIN');
        $this->assertEquals(302, $response->getStatusCode());

        $admin = $this->obtenerUsuario('ADMIN');
        $requestAdmin = Request::create('/cajas/profesores', 'POST');
        $requestAdmin->setUserResolver(fn() => $admin);
        $responseAdmin = $middleware->handle($requestAdmin, fn() => response('OK', 200), 'ADMIN');
        $this->assertEquals(200, $responseAdmin->getStatusCode());

        // 2. Valores límite en VerificarEdadBeneficiarios (24 años activo, 25 años baja, cónyuge 40 años activo)
        $socio = SocioTitular::first();
        $parentescoHijo = Parentesco::where('aplica_limite_edad', true)->first();
        $parentescoConyuge = Parentesco::where('aplica_limite_edad', false)->first();

        if ($socio && $parentescoHijo && $parentescoConyuge) {
            $p24 = Persona::create([
                'nombres' => 'HIJO', 'paterno' => 'VEINTICUATRO',
                'fecha_nacimiento' => now()->subYears(24)->addMonths(2)->toDateString(),
                'tipo_persona' => 'BENEFICIARIO',
            ]);
            $p25 = Persona::create([
                'nombres' => 'HIJO', 'paterno' => 'VEINTICINCO',
                'fecha_nacimiento' => now()->subYears(25)->subDay()->toDateString(),
                'tipo_persona' => 'BENEFICIARIO',
            ]);
            $pConyuge = Persona::create([
                'nombres' => 'CONYUGE', 'paterno' => 'CUARENTA',
                'fecha_nacimiento' => now()->subYears(40)->toDateString(),
                'tipo_persona' => 'BENEFICIARIO',
            ]);

            $b24 = BeneficiarioTitular::create([
                'persona_id' => $p24->id, 'socio_titular_id' => $socio->id,
                'parentesco_id' => $parentescoHijo->id, 'estado_beneficiario' => 'ACTIVO',
            ]);
            $b25 = BeneficiarioTitular::create([
                'persona_id' => $p25->id, 'socio_titular_id' => $socio->id,
                'parentesco_id' => $parentescoHijo->id, 'estado_beneficiario' => 'ACTIVO',
            ]);
            $bConyuge = BeneficiarioTitular::create([
                'persona_id' => $pConyuge->id, 'socio_titular_id' => $socio->id,
                'parentesco_id' => $parentescoConyuge->id, 'estado_beneficiario' => 'ACTIVO',
            ]);

            $this->artisan('beneficiarios:verificar-edad')->assertExitCode(0);

            $this->assertEquals('ACTIVO', $b24->fresh()->estado_beneficiario);
            $this->assertEquals('BAJA', $b25->fresh()->estado_beneficiario);
            $this->assertEquals('ACTIVO', $bConyuge->fresh()->estado_beneficiario);
        }
    }

    /**
     * CB-08: Detector de conflictos del Mapa Horario identifica choques de docente,
     * cruce de ambiente, sin docente, hora inválida y regla COE de piscina (2 docentes => cupo <= 18).
     */
    public function test_cb08_detector_conflictos_mapa_horarios_detecta_choques_y_regla_piscina(): void
    {
        $service = app(HorariosCuposService::class);

        $turnos = [
            // 0 & 1: Mismo docente (id 10) solapado en Martes-Viernes 08:00-09:00 y 08:30-09:30 -> CHOQUE_DOCENTE
            // Además comparten PISCINA GRANDE con cupo 25 en el primero -> CUPO_PISCINA_DOBLE en [0]
            [
                'id' => 1, 'activo' => true, 'es_acceso_libre' => false,
                'disciplina_nombre' => 'NATACION', 'ambiente_id' => 1, 'ambiente' => 'PISCINA GRANDE',
                'instructor_id' => 10, 'instructor_nombre' => 'PROF A',
                'dias_codigos' => [2, 3, 4, 5], 'hora_minutos' => 480, 'hora_fin_minutos' => 540,
                'horario_str' => '08:00 - 09:00', 'cupo_max' => 25,
            ],
            [
                'id' => 2, 'activo' => true, 'es_acceso_libre' => false,
                'disciplina_nombre' => 'NATACION NIÑOS', 'ambiente_id' => 1, 'ambiente' => 'PISCINA GRANDE',
                'instructor_id' => 10, 'instructor_nombre' => 'PROF A',
                'dias_codigos' => [2, 3, 4, 5], 'hora_minutos' => 510, 'hora_fin_minutos' => 570,
                'horario_str' => '08:30 - 09:30', 'cupo_max' => 18,
            ],
            // 2 & 3: Mismo ambiente no-piscina (Cancha id 2) en Sábado 10:00-11:00 -> CHOQUE_AMBIENTE
            // Además [3] no tiene docente -> SIN_DOCENTE
            [
                'id' => 3, 'activo' => true, 'es_acceso_libre' => false,
                'disciplina_nombre' => 'FUTSAL', 'ambiente_id' => 2, 'ambiente' => 'CANCHA POLIFUNCIONAL',
                'instructor_id' => 20, 'instructor_nombre' => 'PROF B',
                'dias_codigos' => [6], 'hora_minutos' => 600, 'hora_fin_minutos' => 660,
                'horario_str' => '10:00 - 11:00', 'cupo_max' => 20,
            ],
            [
                'id' => 4, 'activo' => true, 'es_acceso_libre' => false,
                'disciplina_nombre' => 'BASQUETBALL', 'ambiente_id' => 2, 'ambiente' => 'CANCHA POLIFUNCIONAL',
                'instructor_id' => null, 'instructor_nombre' => 'SIN ASIGNAR',
                'dias_codigos' => [6], 'hora_minutos' => 600, 'hora_fin_minutos' => 660,
                'horario_str' => '10:00 - 11:00', 'cupo_max' => 20,
            ],
            // 4: Turno pausado (activo = false) no debe disparar alertas ni chocar
            [
                'id' => 5, 'activo' => false, 'es_acceso_libre' => false,
                'disciplina_nombre' => 'FUTSAL', 'ambiente_id' => 2, 'ambiente' => 'CANCHA POLIFUNCIONAL',
                'instructor_id' => 20, 'instructor_nombre' => 'PROF B',
                'dias_codigos' => [6], 'hora_minutos' => 600, 'hora_fin_minutos' => 660,
                'horario_str' => '10:00 - 11:00', 'cupo_max' => 20,
            ],
            // 5: Turno limpio sin conflictos
            [
                'id' => 6, 'activo' => true, 'es_acceso_libre' => false,
                'disciplina_nombre' => 'AJEDREZ', 'ambiente_id' => 3, 'ambiente' => 'SALA DE AJEDREZ',
                'instructor_id' => 30, 'instructor_nombre' => 'PROF C',
                'dias_codigos' => [4], 'hora_minutos' => 1020, 'hora_fin_minutos' => 1110,
                'horario_str' => '17:00 - 18:30', 'cupo_max' => 16,
            ],
        ];

        $resumen = $service->detectarConflictosHorarios($turnos);

        $this->assertEquals(4, $resumen['total_turnos_con_alerta']);
        $this->assertEquals(2, $resumen['choques_docente']);
        $this->assertEquals(1, $resumen['cupo_piscina']);
        $this->assertEquals(2, $resumen['choques_ambiente']);
        $this->assertEquals(1, $resumen['sin_docente']);
        $this->assertTrue($turnos[0]['tiene_error']);
        $this->assertEquals('error', $turnos[0]['nivel_alerta']);
        $this->assertFalse($turnos[4]['tiene_error']);
        $this->assertFalse($turnos[5]['tiene_error']);

        // Escenario real de captura: PREPARACION COLMIL 11:00-13:00 SOLO Viernes (día 5)
        // NO debe pintar Martes/Miércoles/Jueves (días 2,3,4) de rojo ni amarillo.
        $turnosPiscina = [
            [
                'id' => 11, 'activo' => true, 'es_acceso_libre' => false,
                'disciplina_nombre' => 'NATACION', 'ambiente_id' => 1, 'ambiente' => 'PISCINA GRANDE',
                'instructor_id' => 101, 'instructor_nombre' => 'MARIA',
                'dias_codigos' => [2, 3, 4, 5], 'hora_minutos' => 660, 'hora_fin_minutos' => 720,
                'horario_str' => '11:00 - 12:00', 'cupo_max' => 18,
            ],
            [
                'id' => 12, 'activo' => true, 'es_acceso_libre' => false,
                'disciplina_nombre' => 'NATACION', 'ambiente_id' => 1, 'ambiente' => 'PISCINA GRANDE',
                'instructor_id' => 102, 'instructor_nombre' => 'ROSALIA',
                'dias_codigos' => [2, 3, 4, 5], 'hora_minutos' => 660, 'hora_fin_minutos' => 720,
                'horario_str' => '11:00 - 12:00', 'cupo_max' => 18,
            ],
            [
                'id' => 13, 'activo' => true, 'es_acceso_libre' => false,
                'disciplina_nombre' => 'NATACION', 'ambiente_id' => 1, 'ambiente' => 'PISCINA GRANDE',
                'instructor_id' => 102, 'instructor_nombre' => 'ROSALIA',
                'dias_codigos' => [2, 3, 4, 5], 'hora_minutos' => 720, 'hora_fin_minutos' => 780,
                'horario_str' => '12:00 - 13:00', 'cupo_max' => 25,
            ],
            [
                'id' => 14, 'activo' => true, 'es_acceso_libre' => false,
                'disciplina_nombre' => 'PREPARACION COLMIL', 'ambiente_id' => 1, 'ambiente' => 'PISCINA GRANDE',
                'instructor_id' => 103, 'instructor_nombre' => 'ALVARO',
                'dias_codigos' => [5], 'hora_minutos' => 660, 'hora_fin_minutos' => 780,
                'horario_str' => '11:00 - 13:00', 'cupo_max' => 30,
            ],
        ];

        $service->detectarConflictosHorarios($turnosPiscina);

        // Martes (2), Miércoles (3), Jueves (4): SIN alertas en ninguno de los 3 turnos
        foreach ([0, 1, 2] as $i) {
            $this->assertArrayNotHasKey('2', $turnosPiscina[$i]['alertas_por_dia']);
            $this->assertArrayNotHasKey('3', $turnosPiscina[$i]['alertas_por_dia']);
            $this->assertArrayNotHasKey('4', $turnosPiscina[$i]['alertas_por_dia']);
        }
        // Viernes (5): 11:00 tiene 3 simultáneos (error) y 12:00 tiene 2 con cupo 25 > 18 (warning)
        $this->assertEquals('CHOQUE_AMBIENTE', $turnosPiscina[0]['alertas_por_dia']['5'][0]['tipo']);
        $this->assertEquals('CUPO_PISCINA_DOBLE', $turnosPiscina[2]['alertas_por_dia']['5'][0]['tipo']);
    }
}
