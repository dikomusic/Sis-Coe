<?php

namespace Tests\Feature\Carnetizacion;

use App\Models\BeneficiarioTitular;
use App\Models\Credencial;
use App\Models\DocumentoRespaldo;
use App\Models\Parentesco;
use App\Models\Persona;
use App\Models\SocioTitular;
use App\Models\User;
use App\Modules\Carnetizacion\Support\TokenVerificacion;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CarnetizacionFlujoTest extends TestCase
{
    use DatabaseTransactions;

    private function crearUsuario(string $rol): User
    {
        return User::create([
            'name'              => 'Test '.$rol,
            'email'             => strtolower($rol).'.carn.'.uniqid().'@siscoe.bo',
            'password'          => Hash::make('TestClave2026!'),
            'rol'               => $rol,
            'email_verified_at' => now(),
        ]);
    }

    private function obtenerParentesco(string $patron, string $fallbackNombre, bool $limiteEdad): Parentesco
    {
        $par = Parentesco::where('nombre', 'ilike', $patron)->first();
        if ($par) {
            return $par;
        }

        return Parentesco::create([
            'nombre'             => $fallbackNombre,
            'aplica_limite_edad' => $limiteEdad,
        ]);
    }

    public function test_promover_particular_a_socio_actualiza_tipo_persona_y_optimiza_foto_gd(): void
    {
        Storage::fake('public');
        $admin = $this->crearUsuario('ADMIN');

        // Persona registrada previamente en Cajas como PARTICULAR
        $ci = '99'.random_int(100000, 999999);
        $particular = Persona::create([
            'ci'           => $ci,
            'nombres'      => 'JUAN CARLOS',
            'paterno'      => 'QUISPE',
            'materno'      => 'MAMANI',
            'tipo_persona' => 'PARTICULAR',
        ]);

        // Subir foto panorámica (800x400) para comprobar recorte automático 21:27 (315x405)
        $foto = UploadedFile::fake()->image('retrato.jpg', 800, 400);

        $res = $this->actingAs($admin)->post(route('carnetizacion.socios.store'), [
            'ci'             => $ci,
            'nombres'        => 'JUAN CARLOS',
            'paterno'        => 'QUISPE',
            'materno'        => 'MAMANI',
            'boleta_pago'    => 'BP-8899',
            'codigo_cossmil' => 'COS-8899',
            'estado_socio'   => 'ACTIVO',
            'foto'           => $foto,
        ]);

        $res->assertRedirect();
        $particular->refresh();

        $this->assertEquals('SOCIO', $particular->tipo_persona);
        $this->assertNotNull($particular->socio);
        $this->assertNotNull($particular->foto);
        Storage::disk('public')->assertExists($particular->foto);

        if (function_exists('getimagesizefromstring')) {
            $info = getimagesizefromstring(Storage::disk('public')->get($particular->foto));
            $this->assertEquals(315, $info[0]);
            $this->assertEquals(405, $info[1]);
        }
    }

    public function test_baja_y_suspension_de_socio_se_propagan_a_beneficiarios_credenciales_y_qr(): void
    {
        $admin = $this->crearUsuario('ADMIN');
        $parEsposa = $this->obtenerParentesco('%ESPOS%', 'ESPOSO/A', false);

        $personaSocio = Persona::create([
            'ci'           => '88'.random_int(100000, 999999),
            'nombres'      => 'ROBERTO',
            'paterno'      => 'FLORES',
            'tipo_persona' => 'SOCIO',
        ]);
        $socio = SocioTitular::create([
            'persona_id'     => $personaSocio->id,
            'boleta_pago'    => 'BP-101',
            'codigo_cossmil' => 'COS-101',
            'estado_socio'   => 'ACTIVO',
        ]);

        $personaBen = Persona::create([
            'ci'           => '87'.random_int(100000, 999999),
            'nombres'      => 'ANA MARIA',
            'paterno'      => 'LOPEZ',
            'tipo_persona' => 'BENEFICIARIO',
        ]);
        $ben = BeneficiarioTitular::create([
            'socio_titular_id'    => $socio->id,
            'persona_id'          => $personaBen->id,
            'parentesco_id'       => $parEsposa->id,
            'estado_beneficiario' => 'ACTIVO',
            'estado_por_titular'  => 'ACTIVO',
        ]);

        $credSocio = Credencial::create([
            'persona_id'        => $personaSocio->id,
            'fecha_emision'     => today(),
            'fecha_vencimiento' => today()->addYears(5),
            'estado'            => 'ACTIVO',
            'motivo_estado'     => 'AFILIACION',
        ]);
        $credBen = Credencial::create([
            'persona_id'        => $personaBen->id,
            'fecha_emision'     => today(),
            'fecha_vencimiento' => today()->addYears(5),
            'estado'            => 'ACTIVO',
            'motivo_estado'     => 'AFILIACION',
        ]);

        // 1. Pasar socio a SUSPENDIDO -> propaga estado_por_titular, conserva plástico, pero QR bloquea como suspendida
        $this->actingAs($admin)->put(route('carnetizacion.socios.update', $socio), [
            'ci'             => $personaSocio->ci,
            'nombres'        => $personaSocio->nombres,
            'paterno'        => $personaSocio->paterno,
            'boleta_pago'    => $socio->boleta_pago,
            'codigo_cossmil' => $socio->codigo_cossmil,
            'estado_socio'   => 'SUSPENDIDO',
        ])->assertRedirect();

        $this->assertEquals('SUSPENDIDO', $ben->fresh()->estado_por_titular);
        $this->assertEquals('ACTIVO', $credSocio->fresh()->estado);

        $this->get(route('carnetizacion.credenciales.verificar', TokenVerificacion::generar($credBen->id)))
            ->assertOk()
            ->assertSee('Credencial suspendida');

        // 2. No permite emitir credencial nueva mientras el socio está SUSPENDIDO
        $this->actingAs($admin)->post(route('carnetizacion.credenciales.store'), [
            'socio_id'          => $socio->id,
            'persona_id'        => $personaBen->id,
            'motivo_estado'     => 'RENOVACION_POR_CADUCIDAD',
            'fecha_vencimiento' => today()->addYears(2)->toDateString(),
        ])->assertSessionHas('error');

        // 3. Pasar socio a BAJA -> propaga BAJA e inactiva credenciales del titular y sus beneficiarios
        $this->actingAs($admin)->put(route('carnetizacion.socios.update', $socio), [
            'ci'             => $personaSocio->ci,
            'nombres'        => $personaSocio->nombres,
            'paterno'        => $personaSocio->paterno,
            'boleta_pago'    => $socio->boleta_pago,
            'codigo_cossmil' => $socio->codigo_cossmil,
            'estado_socio'   => 'BAJA',
        ])->assertRedirect();

        $this->assertEquals('BAJA', $ben->fresh()->estado_por_titular);
        $this->assertEquals('INACTIVO', $credSocio->fresh()->estado);
        $this->assertEquals('INACTIVO', $credBen->fresh()->estado);

        $this->get(route('carnetizacion.credenciales.verificar', TokenVerificacion::generar($credSocio->id)))
            ->assertOk()
            ->assertSee('Credencial anulada');
    }

    public function test_normativa_25_anos_hijos_bloquea_alta_y_topa_vencimiento_credencial(): void
    {
        $admin = $this->crearUsuario('ADMIN');
        $parHijo = $this->obtenerParentesco('%HIJ%', 'HIJO/A', true);

        $personaSocio = Persona::create([
            'ci'           => '77'.random_int(100000, 999999),
            'nombres'      => 'CARLOS',
            'paterno'      => 'MENDOZA',
            'tipo_persona' => 'SOCIO',
        ]);
        $socio = SocioTitular::create([
            'persona_id'     => $personaSocio->id,
            'boleta_pago'    => 'BP-202',
            'codigo_cossmil' => 'COS-202',
            'estado_socio'   => 'ACTIVO',
        ]);

        // 1. Bloquear alta de hijo de 26 años
        $this->actingAs($admin)->post(route('carnetizacion.beneficiarios.store', $socio), [
            'parentesco_id'    => $parHijo->id,
            'nombres'          => 'PEDRO',
            'paterno'          => 'MENDOZA',
            'fecha_nacimiento' => today()->subYears(26)->toDateString(),
        ])->assertSessionHas('error');

        $this->assertDatabaseMissing('personas', ['nombres' => 'PEDRO', 'paterno' => 'MENDOZA']);

        // 2. Registrar hijo de 23 años (cumple 25 en exactamente 2 años) y emitir credencial pidiendo 5 años -> debe topar a 25 años
        $fechaNac23 = today()->subYears(23);
        $cumple25Esperado = $fechaNac23->copy()->addYears(25)->toDateString();

        $this->actingAs($admin)->post(route('carnetizacion.beneficiarios.store', $socio), [
            'parentesco_id'    => $parHijo->id,
            'nombres'          => 'LUCAS',
            'paterno'          => 'MENDOZA',
            'fecha_nacimiento' => $fechaNac23->toDateString(),
        ])->assertRedirect();

        $hijo = BeneficiarioTitular::where('socio_titular_id', $socio->id)->latest('id')->firstOrFail();

        $this->actingAs($admin)->post(route('carnetizacion.credenciales.store'), [
            'socio_id'          => $socio->id,
            'persona_id'        => $hijo->persona_id,
            'motivo_estado'     => 'AFILIACION',
            'fecha_vencimiento' => today()->addYears(5)->toDateString(),
        ])->assertRedirect(route('carnetizacion.credenciales.index'));

        $cred = Credencial::where('persona_id', $hijo->persona_id)->latest('id')->firstOrFail();
        $this->assertEquals($cumple25Esperado, $cred->fecha_vencimiento->toDateString());
    }

    public function test_edicion_beneficiario_impide_baja_directa_y_doble_conyuge(): void
    {
        $admin = $this->crearUsuario('ADMIN');
        $parEsposa = $this->obtenerParentesco('%ESPOS%', 'ESPOSO/A', false);
        $parHijo = $this->obtenerParentesco('%HIJ%', 'HIJO/A', true);

        $personaSocio = Persona::create([
            'ci'           => '66'.random_int(100000, 999999),
            'nombres'      => 'LUIS',
            'paterno'      => 'VARGAS',
            'tipo_persona' => 'SOCIO',
        ]);
        $socio = SocioTitular::create([
            'persona_id'     => $personaSocio->id,
            'boleta_pago'    => 'BP-303',
            'codigo_cossmil' => 'COS-303',
            'estado_socio'   => 'ACTIVO',
        ]);

        $esposaPersona = Persona::create(['nombres' => 'ELENA', 'paterno' => 'TORRES', 'tipo_persona' => 'BENEFICIARIO']);
        BeneficiarioTitular::create([
            'socio_titular_id'    => $socio->id,
            'persona_id'          => $esposaPersona->id,
            'parentesco_id'       => $parEsposa->id,
            'estado_beneficiario' => 'ACTIVO',
            'estado_por_titular'  => 'ACTIVO',
        ]);

        $otroPersona = Persona::create(['nombres' => 'SOFIA', 'paterno' => 'VARGAS', 'tipo_persona' => 'BENEFICIARIO']);
        $otroBen = BeneficiarioTitular::create([
            'socio_titular_id'    => $socio->id,
            'persona_id'          => $otroPersona->id,
            'parentesco_id'       => $parHijo->id,
            'estado_beneficiario' => 'ACTIVO',
            'estado_por_titular'  => 'ACTIVO',
        ]);

        // 1. No puede enviar estado_beneficiario = BAJA por update (debe usar DarDeBaja)
        $this->actingAs($admin)->put(route('carnetizacion.beneficiarios.update', $otroBen), [
            'parentesco_id'       => $parHijo->id,
            'nombres'             => 'SOFIA',
            'paterno'             => 'VARGAS',
            'estado_beneficiario' => 'BAJA',
        ])->assertSessionHasErrors('estado_beneficiario');

        // 2. No puede cambiar parentesco a ESPOSO/A si ya existe otro cónyuge activo
        $this->actingAs($admin)->put(route('carnetizacion.beneficiarios.update', $otroBen), [
            'parentesco_id'       => $parEsposa->id,
            'nombres'             => 'SOFIA',
            'paterno'             => 'VARGAS',
            'estado_beneficiario' => 'ACTIVO',
        ])->assertSessionHas('error');
    }

    public function test_filtros_credenciales_documentos_y_seguridad_rutas(): void
    {
        Storage::fake('local');
        $admin = $this->crearUsuario('ADMIN');
        $guardia = $this->crearUsuario('GUARDIA');

        $personaSocio = Persona::create([
            'ci'           => '55'.random_int(100000, 999999),
            'nombres'      => 'MARCO',
            'paterno'      => 'SILVA',
            'tipo_persona' => 'SOCIO',
        ]);
        $socio = SocioTitular::create([
            'persona_id'     => $personaSocio->id,
            'boleta_pago'    => 'BP-404',
            'codigo_cossmil' => 'COS-404',
            'estado_socio'   => 'ACTIVO',
        ]);

        // Credencial vencida NO debe poder imprimirse
        $credVencida = Credencial::create([
            'persona_id'        => $personaSocio->id,
            'fecha_emision'     => today()->subYears(5),
            'fecha_vencimiento' => today()->subDay(),
            'estado'            => 'ACTIVO',
            'motivo_estado'     => 'AFILIACION',
        ]);

        $this->actingAs($admin)
            ->post(route('carnetizacion.credenciales.pdf.lote'), ['ids' => [$credVencida->id]])
            ->assertSessionHas('error');

        // Pantallas Inicio, Socios y Credenciales (con búsqueda y filtros) responden 200
        $this->actingAs($admin)->get(route('carnetizacion.inicio'))->assertOk()->assertSee('Hijos ≥ 25 años activos');
        $this->actingAs($admin)->get(route('carnetizacion.credenciales.index', ['filtro' => 'vencidas', 'q' => 'SILVA']))
            ->assertOk()
            ->assertSee('MARCO');

        // Subir y eliminar documento de respaldo
        $archivo = UploadedFile::fake()->create('respaldo.pdf', 120, 'application/pdf');
        $this->actingAs($admin)->post(route('carnetizacion.documentos.store', $socio), [
            'persona_id'     => $personaSocio->id,
            'tipo_documento' => 'COSSMIL',
            'archivo'        => $archivo,
            'descripcion'    => 'Prueba respaldo',
        ])->assertRedirect();

        $doc = DocumentoRespaldo::where('persona_id', $personaSocio->id)->latest('id')->firstOrFail();
        Storage::disk('local')->assertExists($doc->ruta_archivo);

        $this->actingAs($admin)->delete(route('carnetizacion.documentos.destroy', $doc))->assertRedirect();
        $this->assertDatabaseMissing('documentos_respaldo', ['id' => $doc->id]);
        Storage::disk('local')->assertMissing($doc->ruta_archivo);

        // Seguridad: GUARDIA bloqueado (redirigido por CheckRole) en rutas legacy /credenciales y /documentos; /carnetizacion/usuarios redirige a /usuarios
        $this->actingAs($guardia)->get('/credenciales/create/socio/'.$socio->id)->assertRedirect();
        $this->actingAs($guardia)->get('/documentos/create/socio/'.$socio->id)->assertRedirect();
        $this->actingAs($admin)->get(route('carnetizacion.usuarios.index'))->assertRedirect(route('usuarios.index'));
    }
}
