<?php

use App\Modules\Carnetizacion\Http\Controllers\Administracion\UsuarioController;
use App\Modules\Carnetizacion\Http\Controllers\Beneficiarios\BeneficiarioController;
use App\Modules\Carnetizacion\Http\Controllers\Credenciales\CredencialController;
use App\Modules\Carnetizacion\Http\Controllers\Credenciales\ImpresionCredencialController;
use App\Modules\Carnetizacion\Http\Controllers\Credenciales\VerificacionCredencialController;
use App\Modules\Carnetizacion\Http\Controllers\Documentos\DocumentoController;
use App\Modules\Carnetizacion\Http\Controllers\InicioController;
use App\Modules\Carnetizacion\Http\Controllers\Socios\SocioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Módulo Carnetización (migrado desde ~/rebuild, adaptado a tablas SISCOE)
|--------------------------------------------------------------------------
| Montado en paralelo bajo /carnetizacion/... sin alterar Cajas ni rutas previas.
*/

// Verificación pública mediante código QR firmado
Route::get('/carnetizacion/verificar/{codigo}', [VerificacionCredencialController::class, 'show'])
    ->middleware('throttle:60,1')
    ->name('carnetizacion.credenciales.verificar');

Route::middleware(['auth', 'role:ADMIN,USUARIO,INVITADO'])
    ->prefix('carnetizacion')
    ->name('carnetizacion.')
    ->group(function () {
        Route::get('/', InicioController::class)->name('inicio');

        // Solo lectura (ADMIN, USUARIO, INVITADO)
        Route::get('/socios', [SocioController::class, 'index'])->name('socios.index');
        Route::get('/socios/{socio}', [SocioController::class, 'show'])->whereNumber('socio')->name('socios.show');
        Route::get('/documentos/{documento}', [DocumentoController::class, 'show'])->whereNumber('documento')->name('documentos.show');
        Route::get('/personas/{persona}/foto', [DocumentoController::class, 'foto'])->whereNumber('persona')->name('personas.foto');

        // Edición y emisión (ADMIN, USUARIO)
        Route::middleware('can:carnetizacion-editar')->group(function () {
            Route::get('/socios/nuevo', [SocioController::class, 'create'])->name('socios.create');
            Route::post('/socios', [SocioController::class, 'store'])->name('socios.store');
            Route::get('/socios/{socio}/editar', [SocioController::class, 'edit'])->whereNumber('socio')->name('socios.edit');
            Route::put('/socios/{socio}', [SocioController::class, 'update'])->whereNumber('socio')->name('socios.update');

            Route::get('/socios/{socio}/beneficiarios/nuevo', [BeneficiarioController::class, 'create'])->whereNumber('socio')->name('beneficiarios.create');
            Route::post('/socios/{socio}/beneficiarios', [BeneficiarioController::class, 'store'])->whereNumber('socio')->name('beneficiarios.store');
            Route::get('/beneficiarios/{beneficiario}/editar', [BeneficiarioController::class, 'edit'])->whereNumber('beneficiario')->name('beneficiarios.edit');
            Route::put('/beneficiarios/{beneficiario}', [BeneficiarioController::class, 'update'])->whereNumber('beneficiario')->name('beneficiarios.update');
            Route::get('/beneficiarios/{beneficiario}/baja', [BeneficiarioController::class, 'baja'])->whereNumber('beneficiario')->name('beneficiarios.baja');
            Route::post('/beneficiarios/{beneficiario}/baja', [BeneficiarioController::class, 'darDeBaja'])->whereNumber('beneficiario')->name('beneficiarios.baja.store');
            Route::post('/beneficiarios/{beneficiario}/reactivar', [BeneficiarioController::class, 'reactivar'])->whereNumber('beneficiario')->name('beneficiarios.reactivar');

            Route::post('/socios/{socio}/documentos', [DocumentoController::class, 'store'])->whereNumber('socio')->name('documentos.store');

            Route::get('/credenciales', [CredencialController::class, 'index'])->name('credenciales.index');
            Route::get('/credenciales/nueva', [CredencialController::class, 'create'])->name('credenciales.create');
            Route::post('/credenciales', [CredencialController::class, 'store'])->name('credenciales.store');
            Route::post('/credenciales/{credencial}/anular', [CredencialController::class, 'anular'])->whereNumber('credencial')->name('credenciales.anular');

            Route::get('/credenciales/pdf', [ImpresionCredencialController::class, 'lote'])->name('credenciales.pdf.lote');
            Route::get('/credenciales/{credencial}/pdf', [ImpresionCredencialController::class, 'show'])->whereNumber('credencial')->name('credenciales.pdf');
        });

        // Administración de usuarios (ADMIN)
        Route::middleware('can:carnetizacion-administrar')->group(function () {
            Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
            Route::get('/usuarios/nuevo', [UsuarioController::class, 'create'])->name('usuarios.create');
            Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
            Route::get('/usuarios/{usuario}/editar', [UsuarioController::class, 'edit'])->whereNumber('usuario')->name('usuarios.edit');
            Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->whereNumber('usuario')->name('usuarios.update');
        });
    });
