<?php

use Illuminate\Support\Facades\Route;

// ========================================================
// CONTROLADORES MODULARES (SCREAMING ARCHITECTURE)
// ========================================================
use App\Modules\Seguridad\Http\Controllers\LoginController;
use App\Modules\Seguridad\Http\Controllers\DashboardController;
use App\Modules\Seguridad\Http\Controllers\UsuarioController;
use App\Modules\Socios\Http\Controllers\SocioTitularController;
use App\Modules\Socios\Http\Controllers\BeneficiarioTitularController;
use App\Modules\Socios\Http\Controllers\DocumentoRespaldoController;
use App\Modules\Credenciales\Http\Controllers\CredencialController;
use App\Modules\Consultas\Http\Controllers\ConsultaGeneralController;
use App\Modules\Consultas\Http\Controllers\ConsultaBeneficiarioController;
use App\Modules\Consultas\Http\Controllers\ConsultaCredencialController;
use App\Modules\Cajas\Http\Controllers\CajaController as CajasModuleController;
use App\Modules\Guardia\Http\Controllers\GuardiaController;
use App\Modules\Guardia\Http\Controllers\GuardiaUsuarioController;
use App\Modules\Guardia\Http\Controllers\NovedadController;
use App\Modules\Guardia\Http\Controllers\TurnoController;
use App\Modules\Guardia\Http\Controllers\VehiculoGuardiaController;

// ========================================================
// RUTAS PÚBLICAS Y AUTENTICACIÓN
// ========================================================
Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// ========================================================
// REDIRECCIÓN INTELIGENTE DE DASHBOARD
// ========================================================
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        $user = auth()->user();
        if ($user->isAdmin()) return redirect()->route('admin.dashboard');
        if ($user->isCajero()) return redirect()->route('cajas.index');
        if ($user->isSupervisorGuardia()) return redirect()->route('guardia.index');
        if ($user->isSecretaria()) return redirect()->route('guardia.eventos.index');
        if ($user->isGuardiaSalonero()) return redirect()->route('guardia.novedades');
        if ($user->isGuardia()) return redirect()->route('guardia.control');
        if ($user->isUsuario()) return redirect()->route('usuario.dashboard');
        if ($user->isInvitado()) return redirect()->route('invitado.dashboard');
        return redirect()->route('consultas.index');
    })->name('dashboard');

    Route::get('/home', function () {
        return redirect()->route('dashboard');
    })->name('home');

    // ====================================================
    // MÓDULO SEGURIDAD Y DASHBOARDS POR ROL
    // ====================================================
    Route::middleware('role:ADMIN')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        // Recursos de socios dentro de admin
        Route::resource('socio', SocioTitularController::class);
        Route::get('socio/{id_titular}/beneficiarios', [BeneficiarioTitularController::class, 'index'])->name('socio.beneficiario.index');
        Route::get('socio/{id_titular}/beneficiarios/create', [BeneficiarioTitularController::class, 'create'])->name('socio.beneficiario.create');
        Route::post('socio/{id_titular}/beneficiarios', [BeneficiarioTitularController::class, 'store'])->name('socio.beneficiario.store');
        Route::get('socio/{id_titular}/beneficiarios/{id}/edit', [BeneficiarioTitularController::class, 'edit'])->name('socio.beneficiario.edit');
        Route::put('socio/{id_titular}/beneficiarios/{id}', [BeneficiarioTitularController::class, 'update'])->name('socio.beneficiario.update');
        Route::delete('socio/{id_titular}/beneficiarios/{id}', [BeneficiarioTitularController::class, 'destroy'])->name('socio.beneficiario.destroy');
        Route::get('/socio/{id}/ficha', [SocioTitularController::class, 'ficha'])->name('socio.ficha');
        Route::get('/socio/{id}/ficha/pdf', [SocioTitularController::class, 'fichaPdf'])->name('socio.ficha.pdf');
    });

    Route::middleware('role:USUARIO')->prefix('usuario')->name('usuario.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'usuario'])->name('dashboard');
    });

    Route::middleware('role:INVITADO')->prefix('invitado')->name('invitado.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'invitado'])->name('dashboard');
    });

    Route::middleware('role:ADMIN')->group(function () {
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::get('/usuarios/crear/{rol?}', [UsuarioController::class, 'create'])->name('usuarios.create');
        Route::post('/usuarios/guardar', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::get('/usuarios/{id}/editar', [UsuarioController::class, 'edit'])->name('usuarios.edit');
        Route::put('/usuarios/{id}', [UsuarioController::class, 'update'])->name('usuarios.update');
        Route::patch('/usuarios/{id}/turno', [UsuarioController::class, 'actualizarTurno'])->name('usuarios.turno');
        Route::delete('/usuarios/{id}', [UsuarioController::class, 'destroy'])->name('usuarios.destroy');
    });

    // ====================================================
    // MÓDULO SOCIOS & BENEFICIARIOS
    // ====================================================
    Route::resource('beneficiarios', BeneficiarioTitularController::class)->middleware('role:ADMIN,USUARIO');

    // Documentos de Respaldo
    Route::get('/documentos/create/{tipo}/{id}', [DocumentoRespaldoController::class, 'create'])->name('documentos.create');
    Route::post('/documentos/store/{tipo}/{id}', [DocumentoRespaldoController::class, 'store'])->name('documentos.store');
    Route::get('/documentos/edit/{documento}', [DocumentoRespaldoController::class, 'edit'])->name('documentos.edit');
    Route::put('/documentos/update/{documento}', [DocumentoRespaldoController::class, 'update'])->name('documentos.update');

    // ====================================================
    // MÓDULO CREDENCIALES
    // ====================================================
    Route::get('/credenciales/create/{tipo}/{id}', [CredencialController::class, 'create'])->name('credenciales.create');
    Route::post('/credenciales/store/{tipo}/{id}', [CredencialController::class, 'store'])->name('credenciales.store');
    Route::get('/credenciales/edit/{tipo}/{id}/{credencial}', [CredencialController::class, 'edit'])->name('credenciales.edit');
    Route::put('/credenciales/update/{tipo}/{id}/{credencial}', [CredencialController::class, 'update'])->name('credenciales.update');
    Route::get('/credenciales/imprimir/{tipo}/{id}', [CredencialController::class, 'imprimir'])->name('credenciales.imprimir');

    // ====================================================
    // MÓDULO CONSULTAS & VERIFICACIÓN
    // ====================================================
    Route::middleware('role:ADMIN,INVITADO,USUARIO')->prefix('consultas')->name('consultas.')->group(function () {
        Route::get('/', [ConsultaGeneralController::class, 'index'])->name('index');
        Route::get('/search', [ConsultaGeneralController::class, 'search'])->name('search');
        Route::get('/detalle/{id}/{tipo}', [ConsultaGeneralController::class, 'detalle'])->name('detalle');
        Route::get('/socios', [ConsultaGeneralController::class, 'buscar'])->name('socio.buscar');
        Route::get('/socios/{id}', [ConsultaGeneralController::class, 'show'])->name('socio.show');
        Route::get('/beneficiarios', [ConsultaBeneficiarioController::class, 'buscar'])->name('beneficiario.buscar');
        Route::get('/beneficiarios/{id}', [ConsultaBeneficiarioController::class, 'show'])->name('beneficiario.show');
        Route::get('/buscar-credencial', [ConsultaCredencialController::class, 'buscar'])->name('credencial.buscar');
    });

    // ====================================================
    // MÓDULO CAJAS & FINANZAS
    // ====================================================
    Route::middleware('role:ADMIN,CAJERO,CAJAS')->prefix('cajas')->name('cajas.')->group(function () {
        Route::get('/', [CajasModuleController::class, 'index'])->name('index');
        Route::get('/ventanilla', [CajasModuleController::class, 'ventanilla'])->name('ventanilla');
        Route::get('/nueva-inscripcion', [CajasModuleController::class, 'ventanilla'])->name('create');
        Route::post('/inscripciones', [CajasModuleController::class, 'guardarInscripcion'])->name('store');
        Route::post('/inscripciones-lote', [CajasModuleController::class, 'guardarLoteInscripciones'])->name('store-lote');
        Route::get('/historial', [CajasModuleController::class, 'historial'])->name('historial');
        Route::patch('/comprobantes/{id}/corregir', [CajasModuleController::class, 'corregirComprobante'])->name('comprobantes.corregir');
        Route::post('/comprobantes/{id}/anular', [CajasModuleController::class, 'anularComprobante'])->name('comprobantes.anular');
        Route::get('/alumnos', [CajasModuleController::class, 'alumnos'])->name('alumnos');
        Route::get('/alumnos/{id}', [CajasModuleController::class, 'detalleAlumno'])->name('alumnos.detalle');
        Route::get('/tarjeta/{id}', [CajasModuleController::class, 'verTarjeta'])->name('tarjeta');
        Route::get('/horarios-cupos', [CajasModuleController::class, 'horarios'])->name('horarios');
        Route::post('/cambiar-temporada', [CajasModuleController::class, 'cambiarTemporada'])->name('cambiar-temporada');
        Route::get('/reprogramaciones', [CajasModuleController::class, 'reprogramaciones'])->name('reprogramaciones');
        Route::post('/reprogramaciones', [CajasModuleController::class, 'guardarReprogramacion'])->name('reprogramaciones.store');
        Route::get('/reportes', [CajasModuleController::class, 'reportes'])->name('reportes');

        // APIs AJAX para la ventanilla rápida
        Route::get('/api/buscar-persona', [CajasModuleController::class, 'buscarPersona'])->name('api.buscarPersona');
        Route::get('/api/disciplinas/{id}/horarios', [CajasModuleController::class, 'obtenerHorariosPorDisciplina'])->name('api.horariosPorDisciplina');
        Route::post('/api/registrar-particular', [CajasModuleController::class, 'registrarParticular'])->name('api.registrarParticular');
    });

    // ====================================================
    // MÓDULO GUARDIA (AISLADO)
    // ====================================================
    Route::prefix('guardia')->name('guardia.')->group(function () {
        // Perfil propio de Guardia (cambio de contraseña por el propio usuario, sin bloqueo por horario)
        Route::middleware('role:ADMIN,GUARDIA,GUARDIA_SALONERO,SUPERVISOR_GUARDIA,SECRETARIA')->group(function () {
            Route::post('/mi-contrasena', [App\Modules\Guardia\Http\Controllers\GuardiaPerfilController::class, 'cambiarContrasena'])
                ->name('mi-contrasena');
        });

        // Cronograma de eventos del COE (SECRETARIA, ADMIN y SUPERVISOR_GUARDIA)
        Route::middleware('role:ADMIN,SUPERVISOR_GUARDIA,SECRETARIA')->prefix('eventos')->name('eventos.')->group(function () {
            Route::get('/', [App\Modules\Guardia\Http\Controllers\EventosCoeController::class, 'index'])->name('index');
            Route::post('/', [App\Modules\Guardia\Http\Controllers\EventosCoeController::class, 'store'])->name('store');
        });

        // Novedades, turnos e informes (cerrar turno e informes accesibles aunque esté fuera de horario)
        Route::middleware('role:ADMIN,GUARDIA,GUARDIA_SALONERO,SUPERVISOR_GUARDIA')->group(function () {
            Route::get('/novedades', [NovedadController::class, 'index'])->name('novedades');
            Route::get('/turnos', [TurnoController::class, 'index'])->name('turnos');
            Route::post('/turnos/cerrar', [TurnoController::class, 'cerrarTurno'])->name('turnos.cerrar');
            Route::post('/turnos/reporte-relevo-pdf', [TurnoController::class, 'generarReporteRelevoPdf'])->name('turnos.relevo-pdf');
            Route::get('/informes/{id}/pdf', [TurnoController::class, 'descargarPdf'])->name('informes.pdf');
            Route::post('/informes/{id}/reintentar', [TurnoController::class, 'reintentarEnvio'])->name('informes.reintentar');
            Route::post('/informes/{id}/whatsapp', [TurnoController::class, 'enviarWhatsapp'])->name('informes.whatsapp');

            Route::middleware('guardia.horario')->group(function () {
                Route::post('/novedades', [NovedadController::class, 'store'])->name('novedades.store');
                Route::post('/informes/{id}/rectificar', [TurnoController::class, 'rectificar'])->name('informes.rectificar');
            });
        });

        // Vistas de supervisión, panel, historial y vehículos (ADMIN, GUARDIA, SUPERVISOR_GUARDIA; bloqueado para GUARDIA_SALONERO)
        Route::middleware('role:ADMIN,GUARDIA,SUPERVISOR_GUARDIA')->group(function () {
            Route::get('/', [GuardiaController::class, 'index'])->name('index');
            Route::get('/vehiculos-dentro', [GuardiaController::class, 'dentro'])->name('dentro');
            Route::get('/historial', [GuardiaController::class, 'historial'])->name('historial');
            Route::get('/exportar-excel', [GuardiaController::class, 'exportarExcel'])->name('exportar.excel');
            Route::get('/exportar-pdf', [GuardiaController::class, 'exportarPdf'])->name('exportar.pdf');

            Route::get('/gestion', [VehiculoGuardiaController::class, 'index'])->name('gestion');
            Route::middleware('guardia.horario')->group(function () {
                Route::post('/gestion', [VehiculoGuardiaController::class, 'store'])->name('gestion.store');
                Route::put('/gestion/{id}', [VehiculoGuardiaController::class, 'update'])->name('gestion.update');
            });
        });

        // Control operativo de ingresos y salidas (ADMIN y GUARDIA; bloqueado para SUPERVISOR_GUARDIA y GUARDIA_SALONERO)
        Route::middleware('role:ADMIN,GUARDIA')->group(function () {
            Route::get('/control', [GuardiaController::class, 'control'])->name('control');
            Route::get('/ingreso', [GuardiaController::class, 'ingreso'])->name('ingreso');
            Route::get('/salida', [GuardiaController::class, 'salida'])->name('salida');

            Route::middleware('guardia.horario')->group(function () {
                Route::post('/ingreso', [GuardiaController::class, 'guardarIngreso'])->name('ingreso.store');
                Route::post('/salida/{id}/confirmar', [GuardiaController::class, 'confirmarSalida'])->name('salida.confirmar');
            });

            Route::get('/api/buscar-persona', [GuardiaController::class, 'buscarPersona'])->name('api.buscarPersona');
            Route::get('/api/buscar-placa', [GuardiaController::class, 'buscarPlaca'])->name('api.buscarPlaca');
        });

        // Administración de usuarios de Guardia, asignación de turnos y mantenimiento (ADMIN y SUPERVISOR_GUARDIA)
        Route::middleware('role:ADMIN,SUPERVISOR_GUARDIA')->group(function () {
            Route::post('/turnos/asignar', [TurnoController::class, 'asignarGuardia'])->name('turnos.asignar');
            Route::post('/turnos/prorroga-relevo', [TurnoController::class, 'asignarProrrogaRelevo'])->name('turnos.prorroga');
            Route::post('/relevos', [TurnoController::class, 'registrarRelevo'])->name('relevos.store');
            Route::post('/novedades/vaciar', [NovedadController::class, 'vaciar'])->name('novedades.vaciar');
            Route::post('/historial/vaciar', [GuardiaController::class, 'vaciarHistorial'])->name('historial.vaciar');
            Route::post('/informes/vaciar', [TurnoController::class, 'vaciarInformes'])->name('informes.vaciar');
        });

        Route::middleware('role:ADMIN,SUPERVISOR_GUARDIA')->prefix('usuarios')->name('usuarios.')->group(function () {
            Route::get('/', [GuardiaUsuarioController::class, 'index'])->name('index');
            Route::post('/', [GuardiaUsuarioController::class, 'store'])->name('store');
            Route::put('/{id}', [GuardiaUsuarioController::class, 'update'])->name('update');
            Route::patch('/{id}/turno', [GuardiaUsuarioController::class, 'asignarTurno'])->name('turno');
            Route::delete('/{id}', [GuardiaUsuarioController::class, 'destroy'])->name('destroy');
        });
    });
});

require __DIR__.'/carnetizacion.php';
