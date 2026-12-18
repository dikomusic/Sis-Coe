<?php

namespace Tests\Feature\Guardia;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GuardiaFlujoTest extends TestCase
{
    use DatabaseTransactions;

    private function crearUsuario(string $rol): User
    {
        return User::create([
            'name'              => 'Test '.$rol,
            'email'             => strtolower($rol).'.grd.'.uniqid().'@siscoe.bo',
            'password'          => Hash::make('TestClave2026!'),
            'rol'               => $rol,
            'email_verified_at' => now(),
        ]);
    }

    public function test_guardia_accede_a_sus_vistas_operativas_y_no_a_cajas_ni_carnetizacion(): void
    {
        $guardia = $this->crearUsuario('GUARDIA');

        $this->actingAs($guardia)->get(route('guardia.control'))
            ->assertOk()
            ->assertSee('vendor/tailwindcss.min.js')
            ->assertDontSee('cdn.tailwindcss.com');

        $this->actingAs($guardia)->get(route('guardia.ingreso'))
            ->assertRedirect(route('guardia.control', ['tab' => 'ingreso']));
        $this->actingAs($guardia)->get(route('guardia.salida'))
            ->assertRedirect(route('guardia.control', ['tab' => 'salidas']));
        $this->actingAs($guardia)->get(route('guardia.dentro'))->assertOk();
        $this->actingAs($guardia)->get(route('guardia.novedades'))->assertOk();
        $this->actingAs($guardia)->get(route('guardia.turnos'))->assertOk();
        $this->actingAs($guardia)->get(route('guardia.historial'))->assertOk();
        $this->actingAs($guardia)->get(route('guardia.gestion'))->assertOk();

        // Aislamiento de roles: Guardia no puede entrar a Cajas ni a Carnetización
        $this->actingAs($guardia)->get(route('cajas.index'))->assertRedirect();
        $this->actingAs($guardia)->get(route('carnetizacion.inicio'))->assertRedirect();
    }

    public function test_supervisor_salonero_y_admin_respetan_matriz_de_permisos_guardia(): void
    {
        $supervisor = $this->crearUsuario('SUPERVISOR_GUARDIA');
        $salonero = $this->crearUsuario('GUARDIA_SALONERO');
        $admin = $this->crearUsuario('ADMIN');

        // Supervisor accede a supervisión y usuarios de guardia, pero no opera ingreso vehicular
        $this->actingAs($supervisor)->get(route('guardia.index'))->assertOk();
        $this->actingAs($supervisor)->get(route('guardia.novedades'))->assertOk();
        $this->actingAs($supervisor)->get(route('guardia.turnos'))->assertOk();
        $this->actingAs($supervisor)->get(route('guardia.usuarios.index'))->assertOk();
        $this->actingAs($supervisor)->get(route('guardia.ingreso'))->assertRedirect();

        // Salonero accede a novedades y turnos, bloqueado en control vehicular
        $this->actingAs($salonero)->get(route('guardia.novedades'))->assertOk();
        $this->actingAs($salonero)->get(route('guardia.turnos'))->assertOk();
        $this->actingAs($salonero)->get(route('guardia.control'))->assertRedirect();
        $this->actingAs($salonero)->get(route('guardia.dentro'))->assertRedirect();

        // Admin puede supervisar Guardia en solo lectura, sin operar control
        $this->actingAs($admin)->get(route('guardia.index'))->assertOk();
        $this->actingAs($admin)->get(route('guardia.historial'))->assertOk();
        $this->actingAs($admin)->get(route('guardia.control'))->assertRedirect();
    }

    public function test_layouts_principales_operan_sin_dependencia_de_cdns_externos(): void
    {
        $admin = $this->crearUsuario('ADMIN');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('vendor/tailwindcss.min.js')
            ->assertSee('vendor/alpine.min.js')
            ->assertDontSee('cdn.tailwindcss.com')
            ->assertDontSee('cdn.jsdelivr.net');

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('vendor/tailwindcss.min.js')
            ->assertDontSee('cdn.tailwindcss.com');

        $this->actingAs($admin)->get(route('carnetizacion.inicio'))
            ->assertOk()
            ->assertSee('vendor/tailwindcss.min.js')
            ->assertDontSee('cdn.tailwindcss.com');
    }
}
