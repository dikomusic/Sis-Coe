<?php

namespace Tests\Feature\Cajas;

use App\Models\ComprobantePago;
use App\Models\Disciplina;
use App\Models\HorarioCurso;
use App\Models\Inscripcion;
use App\Models\Instructor;
use App\Models\Persona;
use App\Models\Tarifa;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CajasFlujoOperativoTest extends TestCase
{
    use DatabaseTransactions;

    protected function obtenerUsuarioPorRol(string $rol): User
    {
        return User::where('rol', $rol)->first() ?? User::factory()->create(['rol' => $rol]);
    }

    public function test_cajero_accede_a_todas_las_vistas_reorganizadas_de_cajas(): void
    {
        $cajero = $this->obtenerUsuarioPorRol('CAJERO');

        $this->actingAs($cajero)->get(route('cajas.index'))->assertOk();
        $this->actingAs($cajero)->get(route('cajas.ventanilla'))->assertOk();
        $this->actingAs($cajero)->get(route('cajas.historial', ['vista' => 'comprobantes']))->assertOk();
        $this->actingAs($cajero)->get(route('cajas.historial', ['vista' => 'inscripciones']))->assertOk();
        $this->actingAs($cajero)->get(route('cajas.horarios'))->assertOk()->assertSee('Mapa Horario')->assertDontSee('+ Nuevo Turno');
        $this->actingAs($cajero)->get(route('cajas.configuracion'))->assertOk()->assertSee('+ Nuevo Turno')->assertSee('Ciclo Piscina (4 Sem.)');
        $this->actingAs($cajero)->get(route('cajas.reprogramaciones'))->assertOk();
        $this->actingAs($cajero)->get(route('cajas.reportes'))->assertOk();
    }

    public function test_admin_accede_a_dashboard_admin_y_gestion_de_horarios(): void
    {
        $admin = $this->obtenerUsuarioPorRol('ADMIN');

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('cajas.horarios'))->assertOk()->assertSee('Mapa Horario');
        $this->actingAs($admin)->get(route('cajas.configuracion'))->assertOk()->assertSee('+ Nuevo Turno');
    }

    public function test_cajero_tiene_crud_completo_de_horarios_y_eliminacion_segura(): void
    {
        $cajero = $this->obtenerUsuarioPorRol('CAJERO');
        $disciplina = Disciplina::where('activo', true)->firstOrFail();
        $instructor = Instructor::where('estado', 'ACTIVO')->first();
        $temporadaActiva = HorarioCurso::where('activo', true)->value('temporada') ?: 'REGULAR';

        // 1. CREAR turno nuevo como CAJERO
        $payloadCrear = [
            'disciplina_id'    => $disciplina->id,
            'instructor_id'    => $instructor?->id,
            'dias_resumen'     => 'lunes a viernes',
            'hora_inicio'      => '18:00',
            'hora_fin'         => '19:00',
            'capacidad_maxima' => 18,
            'temporada'        => $temporadaActiva,
            'activo'           => 1,
        ];

        $this->actingAs($cajero)->post(route('cajas.horarios.store'), $payloadCrear)
            ->assertRedirect(route('cajas.configuracion', ['tab' => 'horarios']))
            ->assertSessionHas('success');

        $horarioCreado = HorarioCurso::where('disciplina_id', $disciplina->id)
            ->where('dias_resumen', 'LUNES A VIERNES')
            ->where('capacidad_maxima', 18)
            ->latest('id')
            ->firstOrFail();

        // 2. EDITAR todos los campos del turno como CAJERO (días, hora, cupo y docente)
        $payloadEditar = [
            'disciplina_id'    => $disciplina->id,
            'instructor_id'    => $instructor?->id,
            'dias_resumen'     => 'martes a viernes',
            'hora_inicio'      => '19:00',
            'hora_fin'         => '20:00',
            'capacidad_maxima' => 25,
            'temporada'        => $temporadaActiva,
            'activo'           => 1,
        ];

        $this->actingAs($cajero)->patch(route('cajas.horarios.update', $horarioCreado->id), $payloadEditar)
            ->assertRedirect(route('cajas.configuracion', ['tab' => 'horarios']))
            ->assertSessionHas('success');

        $horarioCreado->refresh();
        $this->assertEquals('MARTES A VIERNES', $horarioCreado->dias_resumen);
        $this->assertEquals(25, (int) $horarioCreado->capacidad_maxima);
        $this->assertEquals('19:00', substr((string) $horarioCreado->hora_inicio, 0, 5));

        // 3. ELIMINACIÓN FÍSICA cuando el turno tiene 0 inscripciones históricas
        $this->actingAs($cajero)->delete(route('cajas.horarios.destroy', $horarioCreado->id))
            ->assertRedirect(route('cajas.configuracion', ['tab' => 'horarios']))
            ->assertSessionHas('success');

        $this->assertNull(HorarioCurso::find($horarioCreado->id));

        // 4. BLOQUEO con alumno activo + ARCHIVADO SEGURO cuando solo hay historial anulado
        $this->actingAs($cajero)->post(route('cajas.horarios.store'), $payloadCrear)
            ->assertRedirect(route('cajas.configuracion', ['tab' => 'horarios']));

        $horarioConAlumno = HorarioCurso::where('disciplina_id', $disciplina->id)
            ->where('dias_resumen', 'LUNES A VIERNES')
            ->latest('id')
            ->firstOrFail();

        $persona = Persona::create([
            'nombres'      => 'ALUMNO',
            'paterno'      => 'TURNO',
            'tipo_persona' => 'PARTICULAR',
        ]);

        $tarifa = Tarifa::where('activo', true)->firstOrFail();

        $inscripcion = Inscripcion::create([
            'codigo_inscripcion' => 'INS-TEST-' . uniqid(),
            'persona_id'         => $persona->id,
            'horario_curso_id'   => $horarioConAlumno->id,
            'tarifa_id'          => $tarifa->id,
            'fecha_inscripcion'  => now()->toDateString(),
            'fecha_inicio'       => now()->toDateString(),
            'fecha_fin'          => now()->addDays(20)->toDateString(),
            'estado'             => 'ACTIVA',
            'usuario_creador_id' => $cajero->id,
        ]);

        // Con alumno activo debe bloquear la eliminación
        $this->actingAs($cajero)->delete(route('cajas.horarios.destroy', $horarioConAlumno->id))
            ->assertRedirect(route('cajas.configuracion', ['tab' => 'horarios']))
            ->assertSessionHas('error');

        $this->assertTrue((bool) HorarioCurso::findOrFail($horarioConAlumno->id)->activo);

        // Si la inscripción ya está ANULADA (solo historial), debe ARCHIVAR (activo = false) sin borrar de BD
        $inscripcion->update(['estado' => 'ANULADA']);

        $this->actingAs($cajero)->delete(route('cajas.horarios.destroy', $horarioConAlumno->id))
            ->assertRedirect(route('cajas.configuracion', ['tab' => 'horarios']))
            ->assertSessionHas('success');

        $horarioArchivado = HorarioCurso::findOrFail($horarioConAlumno->id);
        $this->assertFalse((bool) $horarioArchivado->activo);
    }

    public function test_cobro_con_descuento_uee_crea_comprobante_y_anulacion_libera_cupo(): void
    {
        $cajero = $this->obtenerUsuarioPorRol('CAJERO');
        $persona = Persona::create([
            'nombres'      => 'PRUEBA',
            'paterno'      => 'TEST',
            'tipo_persona' => 'PARTICULAR',
        ]);

        // Buscar un horario activo con cupo controlado de NATACION y tarifa 8 CLASES
        $horario = HorarioCurso::where('activo', true)
            ->where('dias_resumen', '!=', 'HORARIO LIBRE')
            ->whereHas('disciplina', fn($q) => $q->where('nombre', 'NATACION'))
            ->firstOrFail();

        $tarifaPart = Tarifa::where('activo', true)
            ->where('tipo_persona', 'PARTICULAR')
            ->whereHas('modalidad', fn($q) => $q->where('disciplina_id', $horario->disciplina_id)->where('nombre', '8 CLASES'))
            ->firstOrFail();

        $cupoInicial = $horario->inscripcionesActivas()->count();

        // 1. Cobrar aplicando Descuento U.E.E. validado en servidor (Bs. 240 -> Bs. 120)
        $res = $this->actingAs($cajero)->postJson(route('cajas.store-lote'), [
            'numero_factura' => 'TEST-FAC-9999',
            'items'          => [[
                'persona_id'             => $persona->id,
                'horario_curso_id'       => $horario->id,
                'tarifa_id'              => $tarifaPart->id,
                'fecha_inicio'           => now()->toDateString(),
                'fecha_fin'              => now()->addDays(24)->toDateString(),
                'beneficio_aplicado'     => 'UEE',
                'tipo_beneficio'         => 'UEE',
                'motivo_descuento'       => 'Descuento U.E.E.',
                'autorizacion_descuento' => 'CARNET-UEE-01',
            ]],
        ]);

        $res->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tipo_comprobante', 'FACTURA_EXTERNA')
            ->assertJsonPath('data.total_cobrado', 120);

        // Verificar vista de tarjeta física calibrada a 8.9 × 5.6 cm con coordenadas milimétricas y código de barras
        $tarjetaId = $res->json('data.tarjetas.0.tarjeta_id');
        $this->actingAs($cajero)
            ->get(route('cajas.tarjeta', $tarjetaId))
            ->assertOk()
            ->assertSee('8.9cm 5.6cm')
            ->assertSee('8.9 × 5.6 cm')
            ->assertSee('left: 7.0cm; bottom: 3.8cm;')
            ->assertSee('right: 0.7cm; bottom: 4.3cm;')
            ->assertSee('left: 5.25cm; bottom: 0.65cm;')
            ->assertSee('left: 4.0cm; bottom: 4.4cm;')
            ->assertSee('left: 4.5cm; bottom: 3.65cm;')
            ->assertSee('left: 5.75cm; bottom: 3.65cm;')
            ->assertSee('left: 7.0cm; bottom: 3.65cm;')
            ->assertSee('left: 2.5cm; bottom: 2.9cm;')
            ->assertSee('left: 1.5cm; bottom: 2.2cm; width: 2.4cm; max-width: 2.4cm;')
            ->assertSee('left: 5.0cm; bottom: 2.2cm; width: 3.2cm; max-width: 3.2cm;')
            ->assertSee('NATACION G')
            ->assertSee('<svg', false);

        $comprobanteId = $res->json('data.comprobante_id');
        $this->assertEquals($cupoInicial + 1, $horario->inscripcionesActivas()->count());

        // 2. Anular el comprobante y verificar que libera el cupo y anula tarjeta e inscripción
        $this->actingAs($cajero)
            ->post(route('cajas.comprobantes.anular', $comprobanteId), [
                'motivo_anulacion' => 'Prueba automatizada de anulación',
            ])
            ->assertRedirect();

        $comprobante = ComprobantePago::with('detalles.inscripcion.tarjeta')->findOrFail($comprobanteId);
        $this->assertEquals('ANULADO', $comprobante->estado);
        $this->assertEquals('ANULADA', $comprobante->detalles->first()->inscripcion->estado);
        $this->assertEquals('ANULADA', $comprobante->detalles->first()->inscripcion->tarjeta->estado);
        $this->assertEquals($cupoInicial, $horario->inscripcionesActivas()->count());
    }

    public function test_edicion_rapida_de_particular_guarda_en_mayusculas_y_ci_opcional(): void
    {
        $cajero = $this->obtenerUsuarioPorRol('CAJERO');
        $persona = Persona::create([
            'nombres'      => 'JUAN',
            'paterno'      => 'PEREZ',
            'tipo_persona' => 'PARTICULAR',
        ]);

        $this->actingAs($cajero)
            ->patch(route('cajas.alumnos.update', $persona->id), [
                'nombres'   => 'juan carlos',
                'paterno'   => 'pérez',
                'materno'   => 'lópez',
                'ci'        => 'SN',
                'telf_cel'  => '71234567',
                'direccion' => 'zona sur',
            ])
            ->assertRedirect();

        $persona->refresh();
        $this->assertEquals('JUAN CARLOS', $persona->nombres);
        $this->assertEquals('PÉREZ', $persona->paterno);
        $this->assertEquals('LÓPEZ', $persona->materno);
        $this->assertNull($persona->ci);
        $this->assertEquals('ZONA SUR', $persona->direccion);
    }

    public function test_comando_verificar_edad_beneficiarios_ejecuta_correctamente_en_ndb(): void
    {
        $this->artisan('beneficiarios:verificar-edad')->assertExitCode(0);
    }

    public function test_tarifario_ajedrez_piscina_sesion_y_cupos_oficiales_coe(): void
    {
        // Ajedrez corregido: 4 CLASES (70/120/60) y 8 CLASES (120/220)
        $ajedrez4Part = DB::table('tarifas as t')
            ->join('modalidades as m', 'm.id', '=', 't.modalidad_id')
            ->join('disciplinas as d', 'd.id', '=', 'm.disciplina_id')
            ->where('d.nombre', 'AJEDREZ')->where('m.nombre', '4 CLASES')
            ->where('t.tipo_persona', 'PARTICULAR')->where('t.activo', true)
            ->value('t.precio');
        $ajedrez8Part = DB::table('tarifas as t')
            ->join('modalidades as m', 'm.id', '=', 't.modalidad_id')
            ->join('disciplinas as d', 'd.id', '=', 'm.disciplina_id')
            ->where('d.nombre', 'AJEDREZ')->where('m.nombre', '8 CLASES')
            ->where('t.tipo_persona', 'PARTICULAR')->where('t.activo', true)
            ->value('t.precio');

        $this->assertEquals(120.00, (float) $ajedrez4Part);
        $this->assertEquals(220.00, (float) $ajedrez8Part);

        // Piscina Libre 1 Sesión: 50 adulto / 30 menor
        $piscAdulto = DB::table('tarifas as t')
            ->join('modalidades as m', 'm.id', '=', 't.modalidad_id')
            ->join('disciplinas as d', 'd.id', '=', 'm.disciplina_id')
            ->where('d.nombre', 'PISCINA LIBRE')->where('m.nombre', '1 SESION ADULTO (+15 AÑOS)')
            ->where('t.tipo_persona', 'PARTICULAR')->where('t.activo', true)
            ->value('t.precio');
        $piscMenor = DB::table('tarifas as t')
            ->join('modalidades as m', 'm.id', '=', 't.modalidad_id')
            ->join('disciplinas as d', 'd.id', '=', 'm.disciplina_id')
            ->where('d.nombre', 'PISCINA LIBRE')->where('m.nombre', '1 SESION MENOR (-15 AÑOS)')
            ->where('t.tipo_persona', 'PARTICULAR')->where('t.activo', true)
            ->value('t.precio');

        $this->assertEquals(50.00, (float) $piscAdulto);
        $this->assertEquals(30.00, (float) $piscMenor);

        // Cupos oficiales: Voleibol 60 y Natación 18 / 25
        $cupoVoley = DB::table('horarios_cursos as h')
            ->join('disciplinas as d', 'd.id', '=', 'h.disciplina_id')
            ->where('d.nombre', 'VOLEIBOL')->where('h.temporada', 'REGULAR')
            ->value('h.capacidad_maxima');
        $this->assertEquals(60, (int) $cupoVoley);

        $cuposNat = DB::table('horarios_cursos as h')
            ->join('disciplinas as d', 'd.id', '=', 'h.disciplina_id')
            ->where('d.nombre', 'NATACION')->where('h.temporada', 'REGULAR')
            ->pluck('h.capacidad_maxima')->unique()->sort()->values()->all();
        $this->assertEquals([18, 25], $cuposNat);
    }

    public function test_reprogramacion_con_evidencia_y_cambio_titular_solo_con_cero_asistencias(): void
    {
        Storage::fake('public');
        $cajero = $this->obtenerUsuarioPorRol('CAJERO');

        $hijo = Persona::create(['nombres' => 'MATEO', 'paterno' => 'TEST', 'tipo_persona' => 'PARTICULAR']);
        $madre = Persona::create(['nombres' => 'LAURA', 'paterno' => 'TEST', 'tipo_persona' => 'PARTICULAR']);

        $horariosNat = HorarioCurso::where('activo', true)
            ->where('dias_resumen', '!=', 'HORARIO LIBRE')
            ->whereHas('disciplina', fn($q) => $q->where('nombre', 'NATACION'))
            ->take(2)->get();

        $tarifa = Tarifa::where('activo', true)
            ->where('tipo_persona', 'PARTICULAR')
            ->whereHas('modalidad', fn($q) => $q->where('disciplina_id', $horariosNat[0]->disciplina_id))
            ->firstOrFail();

        $resCobro = $this->actingAs($cajero)->postJson(route('cajas.store-lote'), [
            'numero_factura' => 'TEST-REP-01',
            'items'          => [[
                'persona_id'       => $hijo->id,
                'horario_curso_id' => $horariosNat[0]->id,
                'tarifa_id'        => $tarifa->id,
                'fecha_inicio'     => now()->toDateString(),
                'fecha_fin'        => now()->addDays(24)->toDateString(),
            ]],
        ])->assertCreated();

        $tarjetaId = $resCobro->json('data.tarjetas.0.tarjeta_id');

        // 1. Extensión de fecha SIN Hoja de Ruta ni evidencia debe ser rechazada por validación
        $this->actingAs($cajero)->post(route('cajas.reprogramaciones.store'), [
            'tarjeta_inscripcion_id'  => $tarjetaId,
            'tipo_reprogramacion'     => 'EXTENSION_FECHA',
            'nueva_fecha_vencimiento' => now()->addDays(40)->toDateString(),
            'motivo'                  => 'Intento de extensión sin respaldo de gerencia',
        ])->assertSessionHasErrors(['hoja_ruta', 'evidencia']);

        // 2. Cambio de titular, horario y profesor (con 0 asistencias -> libertad del cajero SIN Hoja de Ruta ni evidencia)
        $this->actingAs($cajero)->post(route('cajas.reprogramaciones.store'), [
            'tarjeta_inscripcion_id'  => $tarjetaId,
            'tipo_reprogramacion'     => 'CAMBIO_TITULAR_HORARIO',
            'nuevo_titular_id'        => $madre->id,
            'nuevo_horario_id'        => $horariosNat[1]->id,
            'motivo'                  => 'Hijo tuvo miedo en el agua y cede clases a la madre',
        ])->assertRedirect()->assertSessionHas('success');

        $insActualizada = Inscripcion::whereHas('tarjeta', fn($q) => $q->where('id', $tarjetaId))->firstOrFail();
        $this->assertEquals($madre->id, $insActualizada->persona_id);
        $this->assertEquals($horariosNat[1]->id, $insActualizada->horario_curso_id);
    }

    public function test_exportacion_arqueo_pdf_y_excel_responde_correctamente(): void
    {
        $cajero = $this->obtenerUsuarioPorRol('CAJERO');

        $resExcel = $this->actingAs($cajero)->get(route('cajas.reportes.excel', ['filtro' => 'dia', 'fecha' => now()->toDateString()]));
        $resExcel->assertOk();
        $this->assertStringContainsString('application/vnd.ms-excel', (string) $resExcel->headers->get('Content-Type'));

        $resPdf = $this->actingAs($cajero)->get(route('cajas.reportes.pdf', ['filtro' => 'dia', 'fecha' => now()->toDateString()]));
        $resPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $resPdf->headers->get('Content-Type'));
    }

    public function test_cajero_gestiona_crud_profesores_pero_es_bloqueado_en_crud_disciplinas(): void
    {
        $cajero = $this->obtenerUsuarioPorRol('CAJERO');

        // /cajas/profesores redirige limpiamente al submódulo Profesores en /cajas/configuracion
        $this->actingAs($cajero)
            ->get(route('cajas.profesores'))
            ->assertRedirect(route('cajas.configuracion', ['tab' => 'profesores']));

        $this->actingAs($cajero)
            ->get(route('cajas.configuracion', ['tab' => 'profesores']))
            ->assertOk()
            ->assertSee('Turnos y Horarios')
            ->assertSee('Profesores')
            ->assertSee('Ciclo Piscina (4 Sem.)')
            ->assertSee('Disciplinas y Tarifas')
            ->assertSee('+ Nuevo Profesor')
            ->assertDontSee('+ Nueva Disciplina');

        $conteoDiscAntes = Disciplina::count();

        // Cajero SÍ tiene CRUD propio de docentes (ej. dar de alta/baja a docente Pamela)
        $this->actingAs($cajero)
            ->post(route('cajas.profesores.store'), [
                'nombres'      => 'pamela',
                'paterno'      => 'suarez',
                'especialidad' => 'natacion',
            ])
            ->assertRedirect(route('cajas.configuracion', ['tab' => 'profesores']))
            ->assertSessionHas('success');

        $profCajero = Instructor::with('persona')->latest('id')->firstOrFail();
        $this->assertEquals('PAMELA', $profCajero->persona->nombres);

        // Cajero sigue bloqueado para crear Disciplinas (solo Gerencia / ADMIN)
        $this->actingAs($cajero)
            ->post(route('cajas.disciplinas.store'), [
                'nombre' => 'DISCIPLINA BLOQUEADA',
            ])
            ->assertRedirect('/home')
            ->assertSessionHas('error');

        $this->assertEquals($conteoDiscAntes, Disciplina::count());
    }

    public function test_admin_puede_crear_y_editar_profesor_y_disciplina(): void
    {
        $admin = $this->obtenerUsuarioPorRol('ADMIN');

        $this->actingAs($admin)
            ->get(route('cajas.configuracion', ['tab' => 'profesores']))
            ->assertOk()
            ->assertSee('+ Nuevo Turno')
            ->assertSee('+ Nuevo Profesor')
            ->assertSee('+ Nueva Disciplina');

        // 1. Crear Profesor sin CI (opcional) y en minúsculas -> se guarda en MAYÚSCULAS
        $this->actingAs($admin)
            ->post(route('cajas.profesores.store'), [
                'nombres'      => 'carlos andrés',
                'paterno'      => 'mendoza',
                'materno'      => 'peña',
                'ci'           => 'S/N',
                'telf_cel'     => '70123456',
                'especialidad' => 'natacion',
            ])
            ->assertRedirect(route('cajas.configuracion', ['tab' => 'profesores']))
            ->assertSessionHas('success');

        $profesor = Instructor::with('persona')->latest('id')->firstOrFail();
        $this->assertEquals('CARLOS ANDRÉS', $profesor->persona->nombres);
        $this->assertEquals('MENDOZA', $profesor->persona->paterno);
        $this->assertNull($profesor->persona->ci);
        $this->assertEquals('INSTRUCTOR', $profesor->persona->tipo_persona);
        $this->assertEquals('NATACION', $profesor->especialidad);
        $this->assertEquals('ACTIVO', $profesor->estado);

        // 2. Editar Profesor (cambiar especialidad y pasar a INACTIVO)
        $this->actingAs($admin)
            ->patch(route('cajas.profesores.update', $profesor->id), [
                'nombres'      => 'carlos andrés',
                'paterno'      => 'mendoza',
                'materno'      => 'peña',
                'ci'           => '9988776 LP',
                'telf_cel'     => '70123456',
                'especialidad' => 'voleibol',
                'estado'       => 'INACTIVO',
            ])
            ->assertRedirect(route('cajas.configuracion', ['tab' => 'profesores']))
            ->assertSessionHas('success');

        $profesor->refresh();
        $this->assertEquals('VOLEIBOL', $profesor->especialidad);
        $this->assertEquals('INACTIVO', $profesor->estado);
        $this->assertEquals('9988776 LP', $profesor->persona->ci);

        // 3. Crear Disciplina en minúsculas -> se guarda en MAYÚSCULAS
        $this->actingAs($admin)
            ->post(route('cajas.disciplinas.store'), [
                'nombre'      => 'tenis de mesa coe',
                'descripcion' => 'Área recreativa oficial',
            ])
            ->assertRedirect(route('cajas.configuracion', ['tab' => 'disciplinas']))
            ->assertSessionHas('success');

        $disciplina = Disciplina::where('nombre', 'TENIS DE MESA COE')->firstOrFail();
        $this->assertTrue((bool) $disciplina->activo);

        // 4. Editar Disciplina (desactivar)
        $this->actingAs($admin)
            ->patch(route('cajas.disciplinas.update', $disciplina->id), [
                'nombre'      => 'tenis de mesa coe',
                'descripcion' => 'Temporada cerrada',
                'activo'      => 0,
            ])
            ->assertRedirect(route('cajas.configuracion', ['tab' => 'disciplinas']))
            ->assertSessionHas('success');

        $disciplina->refresh();
        $this->assertFalse((bool) $disciplina->activo);
        $this->assertEquals('Temporada cerrada', $disciplina->descripcion);
    }

    public function test_alumnos_y_retiro_proporcional_refactura_restantes_y_descuenta_clases_asistidas(): void
    {
        $cajero = $this->obtenerUsuarioPorRol('CAJERO');

        // 1. Verificar vistas de Alumnos con filtros de estado
        $this->actingAs($cajero)->get(route('cajas.alumnos'))->assertOk();
        $this->actingAs($cajero)->get(route('cajas.alumnos', ['estado' => 'ACTIVOS']))->assertOk();
        $this->actingAs($cajero)->get(route('cajas.alumnos', ['estado' => 'VENCIDOS']))->assertOk();
        $this->actingAs($cajero)->get(route('cajas.alumnos', ['estado' => 'ANULADOS']))->assertOk();

        // 2. Caso real del cajero: 2 hermanos en 1 misma factura FAC-FAM-100 (240 + 200 = Bs. 440)
        $hermano1 = Persona::create(['nombres' => 'DIEGO', 'paterno' => 'RETIRO', 'tipo_persona' => 'PARTICULAR']);
        $hermano2 = Persona::create(['nombres' => 'SOFIA', 'paterno' => 'RETIRO', 'tipo_persona' => 'PARTICULAR']);

        $horarioNat = HorarioCurso::where('activo', true)
            ->where('dias_resumen', '!=', 'HORARIO LIBRE')
            ->whereHas('disciplina', fn($q) => $q->where('nombre', 'NATACION'))
            ->firstOrFail();

        $tarifa8 = Tarifa::where('activo', true)
            ->where('tipo_persona', 'PARTICULAR')
            ->whereHas('modalidad', fn($q) => $q->where('disciplina_id', $horarioNat->disciplina_id)->where('cantidad_clases', 8))
            ->firstOrFail();

        // 2 hermanos en 1 misma factura con vigencias individuales distintas (verifica fecha_fin por ítem)
        $fechaFinH1 = now()->addDays(24)->toDateString();
        $fechaFinH2 = now()->addDays(15)->toDateString();

        $res = $this->actingAs($cajero)->postJson(route('cajas.store-lote'), [
            'numero_factura' => 'FAC-FAM-100',
            'items'          => [
                [
                    'persona_id'       => $hermano1->id,
                    'horario_curso_id' => $horarioNat->id,
                    'tarifa_id'        => $tarifa8->id,
                    'fecha_inicio'     => now()->toDateString(),
                    'fecha_fin'        => $fechaFinH1,
                ],
                [
                    'persona_id'       => $hermano2->id,
                    'horario_curso_id' => $horarioNat->id,
                    'tarifa_id'        => $tarifa8->id,
                    'fecha_inicio'     => now()->toDateString(),
                    'fecha_fin'        => $fechaFinH2,
                ],
            ],
        ])->assertCreated();

        $compOrigId = $res->json('data.comprobante_id');
        $insH1 = Inscripcion::where('persona_id', $hermano1->id)->latest('id')->firstOrFail();
        $insH2 = Inscripcion::where('persona_id', $hermano2->id)->latest('id')->firstOrFail();
        $this->assertEquals($fechaFinH1, $insH1->fecha_fin->toDateString());
        $this->assertEquals($fechaFinH2, $insH2->fecha_fin->toDateString());

        // Expediente del alumno muestra botón Retirar / Baja
        $this->actingAs($cajero)
            ->get(route('cajas.alumnos.detalle', $hermano1->id))
            ->assertOk()
            ->assertSee('Retirar / Baja');

        // 3. Hermano 1 se cae y se retira tras asistir a 2/8 clases (Bs. 60 retenidos, Bs. 180 devueltos)
        // Factura original FAC-FAM-100 (480) se anula y se emite FAC-FAM-101 por 240 + 60 = Bs. 300
        $this->actingAs($cajero)
            ->post(route('cajas.inscripciones.anular', $insH1->id), [
                'clases_asistidas' => 2,
                'nueva_factura'    => 'FAC-FAM-101',
                'motivo'           => 'Estudiante se cayó y la madre decidió retirarlo',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $compOrig = ComprobantePago::findOrFail($compOrigId);
        $compNuevo = ComprobantePago::where('numero_factura', 'FAC-FAM-101')->firstOrFail();

        $this->assertEquals('ANULADO', $compOrig->estado);
        $this->assertEquals('EMITIDO', $compNuevo->estado);
        $this->assertEquals(300.0, (float) $compNuevo->total_cobrado);

        // Hermano 1 quedó ANULADA (con 2 asistencias) y Hermano 2 sigue ACTIVA bajo la nueva factura
        $insH1->refresh();
        $insH2->refresh();
        $this->assertEquals('ANULADA', $insH1->estado);
        $this->assertEquals('ANULADA', $insH1->tarjeta->estado);
        $this->assertEquals(2, (int) $insH1->tarjeta->asistencias_utilizadas);

        $this->assertEquals('ACTIVA', $insH2->estado);
        $this->assertEquals('ACTIVA', $insH2->tarjeta->estado);
        $this->assertEquals($compNuevo->id, $insH2->pago->comprobante_id);
    }

    public function test_cambio_docente_hora_solo_una_vez_becado_sin_factura_edicion_ventanilla_y_reposicion_20bs(): void
    {
        $cajero = $this->obtenerUsuarioPorRol('CAJERO');

        // 1. Edición rápida en Ventanilla (corregir nombre equivocado ahí mismo vía AJAX)
        $cliente = Persona::create(['nombres' => 'LUIS EQUIVOCADO', 'paterno' => 'TORRES', 'tipo_persona' => 'PARTICULAR']);
        $resEdit = $this->actingAs($cajero)
            ->patchJson(route('cajas.api.actualizarCliente', $cliente->id), [
                'nombres'  => 'luis alberto',
                'paterno'  => 'torres',
                'ci'       => '',
                'telf_cel' => '77788899',
            ])
            ->assertOk();

        $this->assertEquals('LUIS ALBERTO TORRES', $resEdit->json('persona.nombre_completo'));
        $this->assertEquals('S/CI', $resEdit->json('persona.ci'));

        $horariosNat = HorarioCurso::where('activo', true)
            ->where('dias_resumen', '!=', 'HORARIO LIBRE')
            ->whereHas('disciplina', fn($q) => $q->where('nombre', 'NATACION'))
            ->take(3)
            ->get();

        $tarifa8 = Tarifa::where('activo', true)
            ->where('tipo_persona', 'PARTICULAR')
            ->whereHas('modalidad', fn($q) => $q->where('disciplina_id', $horariosNat[0]->disciplina_id)->where('cantidad_clases', 8))
            ->firstOrFail();

        // 2. Becado (Bs. 0.00) NO requiere factura externa -> auto-genera BECA-... y EXONERADO
        $resBeca = $this->actingAs($cajero)->postJson(route('cajas.store-lote'), [
            'numero_factura' => '',
            'items'          => [[
                'persona_id'         => $cliente->id,
                'horario_curso_id'   => $horariosNat[0]->id,
                'tarifa_id'          => $tarifa8->id,
                'fecha_inicio'       => now()->toDateString(),
                'fecha_fin'          => now()->addDays(24)->toDateString(),
                'beneficio_aplicado' => 'BECADO',
                'tipo_beneficio'     => 'BECADO',
                'motivo_descuento'   => 'Becado autorizado por Jefatura',
            ]],
        ])->assertCreated();

        $this->assertEquals(0.0, (float) $resBeca->json('data.total_cobrado'));
        $this->assertEquals('EXONERADO', $resBeca->json('data.tipo_comprobante'));
        $this->assertStringStartsWith('BECA-', (string) $resBeca->json('data.numero_factura'));

        $tarjetaId = $resBeca->json('data.tarjetas.0.tarjeta_id');

        // 3. Cambio rápido de docente y horario SIN motivo ni evidencia: 1ra vez permitido, 2da vez BLOQUEADO (máx 1 vez)
        $this->actingAs($cajero)
            ->get(route('cajas.alumnos.detalle', $cliente->id))
            ->assertOk()
            ->assertSee('Cambiar Hora');

        $this->actingAs($cajero)->post(route('cajas.reprogramaciones.store'), [
            'tarjeta_inscripcion_id' => $tarjetaId,
            'tipo_reprogramacion'    => 'CAMBIO_HORARIO_DOCENTE',
            'nuevo_horario_id'       => $horariosNat[1]->id,
        ])->assertRedirect()->assertSessionHas('success');

        $ins = Inscripcion::whereHas('tarjeta', fn($q) => $q->where('id', $tarjetaId))->firstOrFail();
        $this->assertEquals($horariosNat[1]->id, $ins->horario_curso_id);

        // 2do intento de cambio de horario/docente -> debe bloquearse
        $this->actingAs($cajero)->post(route('cajas.reprogramaciones.store'), [
            'tarjeta_inscripcion_id' => $tarjetaId,
            'tipo_reprogramacion'    => 'CAMBIO_HORARIO_DOCENTE',
            'nuevo_horario_id'       => $horariosNat[2]->id,
        ])->assertRedirect()->assertSessionHas('error');

        $ins->refresh();
        $this->assertEquals($horariosNat[1]->id, $ins->horario_curso_id);

        // 4. Reposición / renovación de tarjeta perdida por Bs. 20.00
        $this->actingAs($cajero)->post(route('cajas.tarjetas.reponer', $tarjetaId), [
            'numero_factura' => 'FAC-REPO-20',
            'motivo'         => 'Pérdida de cartulina verde',
        ])->assertRedirect()->assertSessionHas('success');

        $compRepo = ComprobantePago::where('numero_factura', 'FAC-REPO-20')->firstOrFail();
        $this->assertEquals(20.0, (float) $compRepo->total_cobrado);
        $this->assertEquals('EMITIDO', $compRepo->estado);

        $ins->refresh();
        $this->assertEquals(1, (int) $ins->tarjeta->reimpresiones_count);
        $this->assertEquals(0.0, (float) $ins->pago->importe_final); // El pago original (becado) no se sobreescribió
    }

    public function test_cajero_configura_ciclo_piscina_4_semanas_y_avanza_siguiente(): void
    {
        $cajero = $this->obtenerUsuarioPorRol('CAJERO');

        // 1. Configurar ciclo oficial de 4 semanas (ej. Martes 01/12/2026 -> Sábado 26/12/2026)
        $this->actingAs($cajero)->post(route('cajas.ciclo-piscina.store'), [
            'nombre'       => 'ciclo diciembre 2026',
            'fecha_inicio' => '2026-12-01',
            'fecha_fin'    => '2026-12-26',
            'observacion'  => 'Regla oficial 4 semanas COE',
            'activar'      => 1,
        ])->assertRedirect()->assertSessionHas('success');

        $cicloDic = \App\Models\CicloPiscina::where('activo', true)->firstOrFail();
        $this->assertEquals('CICLO DICIEMBRE 2026', $cicloDic->nombre);
        $this->assertEquals('2026-12-01', $cicloDic->fecha_inicio->toDateString());
        $this->assertEquals('2026-12-26', $cicloDic->fecha_fin->toDateString());

        // Ventanilla y Horarios deben reflejar el rango activo
        $this->actingAs($cajero)->get(route('cajas.ventanilla'))->assertOk()->assertSee('01/12/2026')->assertSee('26/12/2026');
        $this->actingAs($cajero)->get(route('cajas.horarios'))->assertOk()->assertSee('01/12/2026')->assertSee('26/12/2026');

        // 2. Avanzar al siguiente ciclo (+28 días exactos -> 29/12/2026 al 23/01/2027)
        $this->actingAs($cajero)->post(route('cajas.ciclo-piscina.siguiente'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $cicloSig = \App\Models\CicloPiscina::where('activo', true)->firstOrFail();
        $this->assertEquals('2026-12-29', $cicloSig->fecha_inicio->toDateString());
        $this->assertEquals('2027-01-23', $cicloSig->fecha_fin->toDateString());
        $this->assertFalse((bool) $cicloDic->fresh()->activo);

        // 3. Reactivar ciclo anterior en 1 clic
        $this->actingAs($cajero)->post(route('cajas.ciclo-piscina.activar', $cicloDic->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue((bool) $cicloDic->fresh()->activo);
        $this->assertFalse((bool) $cicloSig->fresh()->activo);
    }

    public function test_historial_anular_reposicion_protege_curso_busqueda_multipalabra_y_filtro_vencidas(): void
    {
        $cajero = $this->obtenerUsuarioPorRol('CAJERO');
        $persona = Persona::create([
            'nombres'      => 'CARLOS ANDRES',
            'paterno'      => 'ZEBALLOS',
            'materno'      => 'MENDOZA',
            'tipo_persona' => 'PARTICULAR',
        ]);

        $horario = HorarioCurso::where('activo', true)
            ->where('dias_resumen', '!=', 'HORARIO LIBRE')
            ->firstOrFail();

        $tarifa = Tarifa::where('activo', true)
            ->where('precio', '>', 0)
            ->whereHas('modalidad', fn($q) => $q->where('disciplina_id', $horario->disciplina_id))
            ->firstOrFail();

        // 1. Crear inscripción activa y luego cobrar reposición de Bs. 20
        $res = $this->actingAs($cajero)->postJson(route('cajas.store-lote'), [
            'numero_factura' => 'FAC-HIST-001',
            'items'          => [[
                'persona_id'       => $persona->id,
                'horario_curso_id' => $horario->id,
                'tarifa_id'        => $tarifa->id,
                'fecha_inicio'     => now()->toDateString(),
                'fecha_fin'        => now()->addDays(20)->toDateString(),
            ]],
        ])->assertCreated();

        $tarjetaId = $res->json('data.tarjetas.0.tarjeta_id');
        $inscripcion = Inscripcion::whereHas('tarjeta', fn($q) => $q->where('id', $tarjetaId))->firstOrFail();

        $this->actingAs($cajero)->post(route('cajas.tarjetas.reponer', $tarjetaId), [
            'numero_factura' => 'FAC-REPO-HIST-20',
            'motivo'         => 'Error al digitar factura de reposición',
        ])->assertRedirect()->assertSessionHas('success');

        $compRepo = ComprobantePago::where('numero_factura', 'FAC-REPO-HIST-20')->firstOrFail();
        $this->assertEquals(1, (int) $inscripcion->tarjeta->fresh()->reimpresiones_count);

        // 2. Anular comprobante de Reposición Bs. 20 -> el curso y la tarjeta DEBEN seguir ACTIVOS
        $this->actingAs($cajero)->post(route('cajas.comprobantes.anular', $compRepo->id), [
            'motivo_anulacion' => 'Factura de reposición duplicada por error',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertEquals('ANULADO', $compRepo->fresh()->estado);
        $this->assertEquals('ACTIVA', $inscripcion->fresh()->estado);
        $this->assertEquals('ACTIVA', $inscripcion->tarjeta->fresh()->estado);
        $this->assertEquals(0, (int) $inscripcion->tarjeta->fresh()->reimpresiones_count);

        // 3. Búsqueda multipalabra "CARLOS ZEBALLOS" debe encontrar en ambas vistas
        $this->actingAs($cajero)
            ->get(route('cajas.historial', ['vista' => 'comprobantes', 'buscar' => 'CARLOS ZEBALLOS']))
            ->assertOk()
            ->assertSee('FAC-HIST-001');

        $this->actingAs($cajero)
            ->get(route('cajas.historial', ['vista' => 'inscripciones', 'buscar' => 'CARLOS ZEBALLOS']))
            ->assertOk()
            ->assertSee($inscripcion->codigo_inscripcion);

        // 4. Filtro VENCIDA real detecta inscripciones ACTIVA cuya fecha_fin ya expiró (y fechas invertidas se normalizan)
        $inscripcion->update([
            'fecha_inicio' => now()->subDays(40)->toDateString(),
            'fecha_fin'    => now()->subDays(5)->toDateString(),
        ]);

        $this->actingAs($cajero)
            ->get(route('cajas.historial', [
                'vista'       => 'inscripciones',
                'buscar'      => 'CARLOS ZEBALLOS',
                'estado'      => 'VENCIDA',
                'fecha_desde' => now()->addDays(2)->toDateString(),
                'fecha_hasta' => now()->subDays(2)->toDateString(),
            ]))
            ->assertOk()
            ->assertSee($inscripcion->codigo_inscripcion)
            ->assertSee('VENCIDA');
    }

    public function test_alumnos_expediente_vigencia_real_borrado_contacto_y_filtro_combinado(): void
    {
        $cajero = $this->obtenerUsuarioPorRol('CAJERO');
        $alumno = Persona::create([
            'nombres'      => 'MATEO',
            'paterno'      => 'ALVAREZ',
            'telf_cel'     => '70011223',
            'direccion'    => 'ZONA NORTE',
            'tipo_persona' => 'PARTICULAR',
        ]);

        // 1. Limpiar celular y dirección a vacío -> debe guardar NULL (no restaurar valor viejo)
        $this->actingAs($cajero)->patch(route('cajas.alumnos.update', $alumno->id), [
            'nombres'   => 'MATEO',
            'paterno'   => 'ALVAREZ',
            'telf_cel'  => '',
            'direccion' => '',
        ])->assertRedirect()->assertSessionHas('success');

        $alumno->refresh();
        $this->assertNull($alumno->telf_cel);
        $this->assertNull($alumno->direccion);

        // 2. Crear una inscripción ya VENCIDA (fecha_fin en el pasado)
        $horario = HorarioCurso::where('activo', true)
            ->where('dias_resumen', '!=', 'HORARIO LIBRE')
            ->with('disciplina')
            ->firstOrFail();
        $tarifa = Tarifa::where('activo', true)
            ->where('precio', '>', 0)
            ->whereHas('modalidad', fn($q) => $q->where('disciplina_id', $horario->disciplina_id))
            ->firstOrFail();

        $res = $this->actingAs($cajero)->postJson(route('cajas.store-lote'), [
            'numero_factura' => 'FAC-ALU-VENC-01',
            'items'          => [[
                'persona_id'       => $alumno->id,
                'horario_curso_id' => $horario->id,
                'tarifa_id'        => $tarifa->id,
                'fecha_inicio'     => now()->subDays(40)->toDateString(),
                'fecha_fin'        => now()->subDays(10)->toDateString(),
            ]],
        ])->assertCreated();

        // Expediente debe mostrar VENCIDA y botón Renovar (y cursosActivosCount = 0)
        $this->actingAs($cajero)
            ->get(route('cajas.alumnos.detalle', $alumno->id))
            ->assertOk()
            ->assertViewHas('cursosActivosCount', 0)
            ->assertSee('VENCIDA')
            ->assertSee('Renovar');

        // 3. Filtro combinado ACTIVOS + disciplina NO debe incluir a este alumno vencido; VENCIDOS + disciplina SÍ
        $discNombre = $horario->disciplina->nombre;
        $this->actingAs($cajero)
            ->get(route('cajas.alumnos', ['estado' => 'ACTIVOS', 'disciplina' => $discNombre, 'search' => 'MATEO ALVAREZ']))
            ->assertOk()
            ->assertViewHas('alumnos', fn($pag) => $pag->total() === 0);

        $this->actingAs($cajero)
            ->get(route('cajas.alumnos', ['estado' => 'VENCIDOS', 'disciplina' => $discNombre, 'search' => 'MATEO ALVAREZ', 'orden' => 'alfabetico']))
            ->assertOk()
            ->assertViewHas('alumnos', fn($pag) => $pag->total() === 1)
            ->assertSee('MATEO ALVAREZ');
    }

    public function test_horarios_bloquea_bajar_cupo_menor_a_activos_y_valida_temporada(): void
    {
        $cajero = $this->obtenerUsuarioPorRol('CAJERO');

        $horarioBase = HorarioCurso::where('activo', true)
            ->where('dias_resumen', '!=', 'HORARIO LIBRE')
            ->firstOrFail();

        $tarifa = Tarifa::where('activo', true)
            ->where('precio', '>', 0)
            ->whereHas('modalidad', fn($q) => $q->where('disciplina_id', $horarioBase->disciplina_id))
            ->firstOrFail();

        // 1. Crear turno controlado con cupo = 5
        $turno = HorarioCurso::create([
            'disciplina_id'    => $horarioBase->disciplina_id,
            'ambiente_id'      => $horarioBase->ambiente_id,
            'nivel_id'         => $horarioBase->nivel_id,
            'instructor_id'    => $horarioBase->instructor_id,
            'temporada'        => $horarioBase->temporada ?? 'REGULAR',
            'dias_resumen'     => 'MARTES A VIERNES',
            'hora_inicio'      => '19:00:00',
            'hora_fin'         => '20:00:00',
            'capacidad_maxima' => 5,
            'activo'           => true,
        ]);

        // 2. Inscribir 2 alumnos activos en ese turno
        $p1 = Persona::create(['nombres' => 'ALUMNO UNO', 'paterno' => 'CUPO', 'tipo_persona' => 'PARTICULAR']);
        $p2 = Persona::create(['nombres' => 'ALUMNO DOS', 'paterno' => 'CUPO', 'tipo_persona' => 'PARTICULAR']);

        $this->actingAs($cajero)->postJson(route('cajas.store-lote'), [
            'numero_factura' => 'FAC-CUPO-GUARD-01',
            'items'          => [
                [
                    'persona_id'       => $p1->id,
                    'horario_curso_id' => $turno->id,
                    'tarifa_id'        => $tarifa->id,
                    'fecha_inicio'     => now()->toDateString(),
                    'fecha_fin'        => now()->addDays(25)->toDateString(),
                ],
                [
                    'persona_id'       => $p2->id,
                    'horario_curso_id' => $turno->id,
                    'tarifa_id'        => $tarifa->id,
                    'fecha_inicio'     => now()->toDateString(),
                    'fecha_fin'        => now()->addDays(25)->toDateString(),
                ],
            ],
        ])->assertCreated();

        // 3. Intentar bajar el cupo a 1 (< 2 alumnos activos) -> DEBE BLOQUEARSE
        $this->actingAs($cajero)->patch(route('cajas.horarios.update', $turno->id), [
            'disciplina_id'    => $turno->disciplina_id,
            'ambiente_id'      => $turno->ambiente_id,
            'nivel_id'         => $turno->nivel_id,
            'instructor_id'    => $turno->instructor_id,
            'dias_resumen'     => 'martes a viernes',
            'hora_inicio'      => '19:00',
            'hora_fin'         => '20:00',
            'capacidad_maxima' => 1,
            'activo'           => 1,
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertEquals(5, (int) $turno->fresh()->capacidad_maxima);

        // 4. Bajar el cupo a 2 (== 2 alumnos activos) -> DEBE PERMITIRSE y normalizar dias_resumen a MAYÚSCULAS
        $this->actingAs($cajero)->patch(route('cajas.horarios.update', $turno->id), [
            'disciplina_id'    => $turno->disciplina_id,
            'ambiente_id'      => $turno->ambiente_id,
            'nivel_id'         => $turno->nivel_id,
            'instructor_id'    => $turno->instructor_id,
            'dias_resumen'     => '  martes a viernes  ',
            'hora_inicio'      => '19:00',
            'hora_fin'         => '20:00',
            'capacidad_maxima' => 2,
            'activo'           => 1,
        ])->assertRedirect()->assertSessionHas('success');

        $turno->refresh();
        $this->assertEquals(2, (int) $turno->capacidad_maxima);
        $this->assertEquals('MARTES A VIERNES', $turno->dias_resumen);

        // 5. Validar CambiarTemporadaRequest (rechaza temporada inválida, acepta VACACIONES)
        $this->actingAs($cajero)->post(route('cajas.cambiar-temporada'), [
            'temporada' => 'INVIERNO',
        ])->assertSessionHasErrors('temporada');

        $this->actingAs($cajero)->post(route('cajas.cambiar-temporada'), [
            'temporada' => 'VACACIONES',
        ])->assertRedirect()->assertSessionHas('success');

        // 6. Verificar renderizado limpio de Horarios y Cupos con JS modular e Imprimir Nómina
        $this->actingAs($cajero)
            ->get(route('cajas.horarios'))
            ->assertOk()
            ->assertSee('Imprimir Nómina')
            ->assertSee('js/cajas/horarios.js');
    }

    public function test_profesores_lista_limpia_ci_inst_y_bloquea_inactivar_con_turnos_activos(): void
    {
        $cajero = $this->obtenerUsuarioPorRol('CAJERO');

        // 1. Persona con CI sintético INST-999 debe mostrarse como S/CI y limpiarse al actualizar
        $persona = Persona::create([
            'nombres'      => 'SILVIA',
            'paterno'      => 'PAREDES',
            'tipo_persona' => 'INSTRUCTOR',
        ]);
        \Illuminate\Support\Facades\DB::table('personas')
            ->where('id', $persona->id)
            ->update(['ci' => 'INST-999']);

        $persona->refresh();
        $this->assertEquals('S/CI', $persona->ci_completo);

        $profesor = \App\Models\Instructor::create([
            'persona_id'   => $persona->id,
            'especialidad' => 'NATACION',
            'estado'       => 'ACTIVO',
        ]);

        $disc = \App\Models\Disciplina::where('activo', true)->firstOrFail();
        $turno = HorarioCurso::create([
            'disciplina_id'    => $disc->id,
            'temporada'        => 'REGULAR',
            'dias_resumen'     => 'MARTES A VIERNES',
            'hora_inicio'      => '18:00:00',
            'hora_fin'         => '19:00:00',
            'capacidad_maxima' => 15,
            'activo'           => true,
        ]);
        $profesor->horarios()->attach($turno->id, ['rol' => 'TITULAR']);

        // 2. Intentar inactivar mientras tiene 1 turno activo -> DEBE BLOQUEARSE
        $this->actingAs($cajero)->patch(route('cajas.profesores.update', $profesor->id), [
            'nombres'      => 'SILVIA',
            'paterno'      => 'PAREDES',
            'ci'           => 'INST-999',
            'especialidad' => 'NATACION',
            'estado'       => 'INACTIVO',
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertEquals('ACTIVO', $profesor->fresh()->estado);

        // 3. Pausar el turno y volver a intentar -> DEBE PERMITIRSE y normalizar INST-999 a NULL
        $turno->update(['activo' => false]);

        $this->actingAs($cajero)->patch(route('cajas.profesores.update', $profesor->id), [
            'nombres'      => 'SILVIA',
            'paterno'      => 'PAREDES',
            'ci'           => 'INST-999',
            'especialidad' => 'NATACION',
            'estado'       => 'INACTIVO',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertEquals('INACTIVO', $profesor->fresh()->estado);
        $this->assertNull($persona->fresh()->ci);

        // 4. Verificar que Configuración Oferta -> Profesores renderiza la vista Lista sin CI sintético
        $this->actingAs($cajero)
            ->get(route('cajas.configuracion', ['tab' => 'profesores']))
            ->assertOk()
            ->assertSee('Con turnos')
            ->assertSee('Orden: Más turnos')
            ->assertDontSee('INST-999');
    }

    public function test_separacion_horarios_solo_visualizacion_vs_configuracion_y_antiduplicados_profesor(): void
    {
        $cajero = $this->obtenerUsuarioPorRol('CAJERO');

        // 1. Horarios y Cupos es SOLO VISUALIZACIÓN (sin + Nuevo Turno ni +Cobrar) e incluye Generador PNG para WhatsApp
        $this->actingAs($cajero)
            ->get(route('cajas.horarios'))
            ->assertOk()
            ->assertViewHas('tarifasPorDisciplina', fn($t) => is_array($t) && !empty($t))
            ->assertSee('Mapa Horario')
            ->assertSee('Imprimir Nómina')
            ->assertSee('Compartir PNG')
            ->assertSee('HORARIO VACACIONAL')
            ->assertSee('Copiar Imagen y Abrir WhatsApp')
            ->assertSee('js/cajas/horarios-share-canvas.js')
            ->assertSee('js/cajas/horarios.js')
            ->assertDontSee('+ Nuevo Turno')
            ->assertDontSee('+Cobrar');

        // 2. Configuración Oferta contiene los 4 submódulos dedicados
        $this->actingAs($cajero)
            ->get(route('cajas.configuracion'))
            ->assertOk()
            ->assertSee('Turnos y Horarios')
            ->assertSee('Profesores')
            ->assertSee('Ciclo Piscina (4 Sem.)')
            ->assertSee('Disciplinas y Tarifas')
            ->assertSee('js/cajas/configuracion.js');

        // 3. Regla anti-duplicados: impide crear otro docente con el mismo nombre completo (ej. FELIPE RIOS)
        $existente = Instructor::with('persona')->where('estado', 'ACTIVO')->firstOrFail();
        $totalAntes = Instructor::count();

        $this->actingAs($cajero)
            ->post(route('cajas.profesores.store'), [
                'nombres'      => mb_strtolower($existente->persona->nombres, 'UTF-8'),
                'paterno'      => mb_strtolower($existente->persona->paterno, 'UTF-8'),
                'materno'      => $existente->persona->materno ? mb_strtolower($existente->persona->materno, 'UTF-8') : '',
                'especialidad' => 'NATACION',
            ])
            ->assertRedirect(route('cajas.configuracion', ['tab' => 'profesores']))
            ->assertSessionHas('error');

        $this->assertEquals($totalAntes, Instructor::count());

        // 4. Endpoint AJAX de Nómina bajo demanda + JS modulares de Dashboard y Reprogramaciones + /usuarios
        $turnoActivo = HorarioCurso::where('activo', true)->firstOrFail();
        $this->actingAs($cajero)
            ->getJson(route('cajas.api.nominaTurno', $turnoActivo->id))
            ->assertOk()
            ->assertJsonStructure(['horario_id', 'alumnos', 'total_activos', 'total_ex_alumnos', 'total_historico_personas']);

        $this->actingAs($cajero)->get(route('cajas.index'))->assertOk()->assertSee('js/cajas/dashboard.js');
        $this->actingAs($cajero)->get(route('cajas.reprogramaciones'))->assertOk()->assertSee('js/cajas/reprogramaciones.js');

        $admin = $this->obtenerUsuarioPorRol('ADMIN');
        $this->actingAs($admin)->get(route('usuarios.index'))->assertOk();
    }

    public function test_database_seeder_es_idempotente_y_garantiza_catalogo_oficial_sin_credenciales_fijas(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $totalDisciplinas1 = DB::table('disciplinas')->count();
        $totalInstructores1 = DB::table('instructores')->count();
        $totalHorarios1 = DB::table('horarios_cursos')->count();

        // Ejecutar por segunda vez debe ser 100% idempotente (cero duplicados)
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->assertEquals($totalDisciplinas1, DB::table('disciplinas')->count());
        $this->assertEquals($totalInstructores1, DB::table('instructores')->count());
        $this->assertEquals($totalHorarios1, DB::table('horarios_cursos')->count());

        $this->assertDatabaseHas('disciplinas', ['nombre' => 'NATACION', 'activo' => true]);
        $this->assertDatabaseHas('disciplinas', ['nombre' => 'GIMNASIO', 'activo' => true]);
        $this->assertDatabaseHas('disciplinas', ['nombre' => 'PISCINA LIBRE', 'activo' => true]);
        $this->assertDatabaseHas('ciclos_piscina', ['activo' => true]);

        // Verificar comando seguro siscoe:crear-admin sin contraseñas en código
        $correoTest = 'admin.cli.test.' . uniqid() . '@siscoe.bo';
        $this->artisan('siscoe:crear-admin', [
            '--name'  => 'Admin Prueba CLI',
            '--email' => $correoTest,
            '--rol'   => 'ADMIN',
        ])
            ->expectsQuestion('Contraseña (mínimo 8 caracteres)', 'ClaveSegura99!')
            ->expectsQuestion('Confirmar contraseña', 'ClaveSegura99!')
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', ['email' => $correoTest, 'rol' => 'ADMIN']);
    }
}
