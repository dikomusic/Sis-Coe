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
use App\Modules\Cajas\Http\Controllers\PanelCajaController;
use App\Modules\Cajas\Http\Controllers\VentanillaController;
use App\Modules\Cajas\Http\Controllers\HistorialCobrosController;
use App\Modules\Cajas\Http\Controllers\HorariosCuposController;
use App\Modules\Cajas\Http\Controllers\ConfiguracionOfertaController;
use App\Modules\Cajas\Http\Controllers\ReprogramacionController;
use App\Modules\Cajas\Http\Controllers\ReportesCajaController;
use App\Modules\Cajas\Http\Controllers\ClienteCajaController;
use App\Modules\Cajas\Http\Controllers\ProfesoresDisciplinasController;
use App\Modules\Cajas\Http\Controllers\CicloPiscinaController;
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

    // Documentos de Respaldo (legacy protegido por rol)
    Route::middleware('role:ADMIN,USUARIO')->group(function () {
        Route::get('/documentos/create/{tipo}/{id}', [DocumentoRespaldoController::class, 'create'])->name('documentos.create');
        Route::post('/documentos/store/{tipo}/{id}', [DocumentoRespaldoController::class, 'store'])->name('documentos.store');
        Route::get('/documentos/edit/{documento}', [DocumentoRespaldoController::class, 'edit'])->name('documentos.edit');
        Route::put('/documentos/update/{documento}', [DocumentoRespaldoController::class, 'update'])->name('documentos.update');

        // MÓDULO CREDENCIALES (legacy protegido por rol)
        Route::get('/credenciales/create/{tipo}/{id}', [CredencialController::class, 'create'])->name('credenciales.create');
        Route::post('/credenciales/store/{tipo}/{id}', [CredencialController::class, 'store'])->name('credenciales.store');
        Route::get('/credenciales/edit/{tipo}/{id}/{credencial}', [CredencialController::class, 'edit'])->name('credenciales.edit');
        Route::put('/credenciales/update/{tipo}/{id}/{credencial}', [CredencialController::class, 'update'])->name('credenciales.update');
        Route::get('/credenciales/imprimir/{tipo}/{id}', [CredencialController::class, 'imprimir'])->name('credenciales.imprimir');
    });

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
    // MÓDULO CAJAS & FINANZAS (CONTROLADORES SRP)
    // ====================================================
    Route::middleware('role:ADMIN,CAJERO,CAJAS')->prefix('cajas')->name('cajas.')->group(function () {
        // Panel Operativo
        Route::get('/', [PanelCajaController::class, 'index'])->name('index');

        // Ventanilla POS & Tarjetas
        Route::get('/ventanilla', [VentanillaController::class, 'index'])->name('ventanilla');
        Route::get('/nueva-inscripcion', [VentanillaController::class, 'index'])->name('create');
        Route::post('/inscripciones', [VentanillaController::class, 'guardarInscripcion'])->name('store');
        Route::post('/inscripciones-lote', [VentanillaController::class, 'guardarLoteInscripciones'])->name('store-lote');
        Route::get('/tarjeta/{id}', [VentanillaController::class, 'verTarjeta'])->name('tarjeta');

        // APIs AJAX para Ventanilla y Panel
        Route::get('/api/buscar-persona', [VentanillaController::class, 'buscarPersona'])->name('api.buscarPersona');
        Route::get('/api/disciplinas/{id}/horarios', [VentanillaController::class, 'obtenerHorariosPorDisciplina'])->name('api.horariosPorDisciplina');
        Route::post('/api/registrar-particular', [VentanillaController::class, 'registrarParticular'])->name('api.registrarParticular');
        Route::patch('/api/clientes/{id}', [VentanillaController::class, 'actualizarClienteRapido'])->name('api.actualizarCliente');

        // Historial de Cobros y Facturación (1:N)
        Route::get('/historial', [HistorialCobrosController::class, 'index'])->name('historial');
        Route::patch('/comprobantes/{id}/corregir', [HistorialCobrosController::class, 'corregir'])->name('comprobantes.corregir');
        Route::post('/comprobantes/{id}/anular', [HistorialCobrosController::class, 'anular'])->name('comprobantes.anular');

        // Clientes / Alumnos & Expediente (Retiro proporcional + refacturación + Reposición Bs. 20)
        Route::get('/alumnos', [ClienteCajaController::class, 'index'])->name('alumnos');
        Route::get('/alumnos/{id}', [ClienteCajaController::class, 'show'])->name('alumnos.detalle');
        Route::patch('/alumnos/{id}', [ClienteCajaController::class, 'update'])->name('alumnos.update');
        Route::post('/inscripciones/{id}/anular', [ClienteCajaController::class, 'anularInscripcion'])->name('inscripciones.anular');
        Route::post('/tarjetas/{id}/reponer', [ClienteCajaController::class, 'reponerTarjeta'])->name('tarjetas.reponer');

        // Horarios y Cupos (Módulo de SOLO VISUALIZACIÓN: Mapa Semanal, Cupos y Nóminas bajo demanda)
        Route::get('/horarios-cupos', [HorariosCuposController::class, 'index'])->name('horarios');
        Route::get('/api/horarios/{id}/nomina', [HorariosCuposController::class, 'nominaTurno'])->name('api.nominaTurno');

        // Configuración de Oferta (4 Submódulos: Turnos y Horarios, Profesores, Ciclo Piscina, Disciplinas)
        Route::get('/configuracion', [ConfiguracionOfertaController::class, 'index'])->name('configuracion');
        Route::post('/cambiar-temporada', [ConfiguracionOfertaController::class, 'cambiarTemporada'])->name('cambiar-temporada');
        Route::post('/horarios-cupos', [ConfiguracionOfertaController::class, 'store'])->name('horarios.store');
        Route::patch('/horarios-cupos/{id}', [ConfiguracionOfertaController::class, 'update'])->name('horarios.update');
        Route::delete('/horarios-cupos/{id}', [ConfiguracionOfertaController::class, 'destroy'])->name('horarios.destroy');

        // Ciclo Oficial de 4 Semanas de Piscina (Configurable por CAJERO y ADMIN)
        Route::post('/ciclo-piscina', [CicloPiscinaController::class, 'store'])->name('ciclo-piscina.store');
        Route::post('/ciclo-piscina/siguiente', [CicloPiscinaController::class, 'siguiente'])->name('ciclo-piscina.siguiente');
        Route::post('/ciclo-piscina/{id}/activar', [CicloPiscinaController::class, 'activar'])->name('ciclo-piscina.activar');

        // Profesores (CRUD habilitado para CAJERO y ADMIN) y Disciplinas (CRUD SOLO ADMIN)
        Route::get('/profesores', [ProfesoresDisciplinasController::class, 'index'])->name('profesores');
        Route::post('/profesores', [ProfesoresDisciplinasController::class, 'storeProfesor'])->name('profesores.store');
        Route::patch('/profesores/{id}', [ProfesoresDisciplinasController::class, 'updateProfesor'])->name('profesores.update');

        Route::middleware('role:ADMIN')->group(function () {
            Route::post('/disciplinas', [ProfesoresDisciplinasController::class, 'storeDisciplina'])->name('disciplinas.store');
            Route::patch('/disciplinas/{id}', [ProfesoresDisciplinasController::class, 'updateDisciplina'])->name('disciplinas.update');
        });

        // Reprogramaciones (Extensión de fecha y Cambio de Titular/Horario con Evidencia)
        Route::get('/reprogramaciones', [ReprogramacionController::class, 'index'])->name('reprogramaciones');
        Route::get('/api/reprogramaciones/tarjetas', [ReprogramacionController::class, 'buscarTarjetas'])->name('api.reprogramaciones.tarjetas');
        Route::post('/reprogramaciones', [ReprogramacionController::class, 'store'])->name('reprogramaciones.store');

        // Arqueo y Reportes (Vista + PDF con firmas + Excel)
        Route::get('/reportes', [ReportesCajaController::class, 'index'])->name('reportes');
        Route::get('/reportes/pdf', [ReportesCajaController::class, 'exportarPdf'])->name('reportes.pdf');
        Route::get('/reportes/excel', [ReportesCajaController::class, 'exportarExcel'])->name('reportes.excel');
    });

    // ====================================================
    // MÓDULO GUARDIA (AISLADO)
    // ====================================================
    Route::prefix('guardia')->name('guardia.')->group(function () {
        // Perfil propio de Guardia (cambio de contraseña por el propio usuario, sin bloqueo por horario)
        Route::middleware('role:ADMIN,GUARDIA,GUARDIA_SALONERO,SUPERVISOR_GUARDIA')->group(function () {
            Route::post('/mi-contrasena', [App\Modules\Guardia\Http\Controllers\GuardiaPerfilController::class, 'cambiarContrasena'])
                ->name('mi-contrasena');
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
                Route::post('/informes/{id}/rectificar', [TurnoController::class, 'rectificar'])->name('informes.rectificar');
            });
        });

        // Registro de novedades (solo GUARDIA y GUARDIA_SALONERO; ADMIN y SUPERVISOR_GUARDIA solo pueden ver)
        Route::middleware(['role:GUARDIA,GUARDIA_SALONERO', 'guardia.horario'])->group(function () {
            Route::post('/novedades', [NovedadController::class, 'store'])->name('novedades.store');
        });

        // Vistas de supervisión, panel, historial y vehículos (ADMIN, GUARDIA, SUPERVISOR_GUARDIA; bloqueado para GUARDIA_SALONERO)
        Route::middleware('role:ADMIN,GUARDIA,SUPERVISOR_GUARDIA')->group(function () {
            Route::get('/', [GuardiaController::class, 'index'])->name('index');
            Route::get('/vehiculos-dentro', [GuardiaController::class, 'dentro'])->name('dentro');
            Route::get('/historial', [GuardiaController::class, 'historial'])->name('historial');
            Route::get('/exportar-excel', [GuardiaController::class, 'exportarExcel'])->name('exportar.excel');
            Route::get('/exportar-pdf', [GuardiaController::class, 'exportarPdf'])->name('exportar.pdf');
            Route::get('/gestion', [VehiculoGuardiaController::class, 'index'])->name('gestion');
        });

        // Control operativo de ingresos, salidas y registro de vehículos (solo GUARDIA; ADMIN y SUPERVISOR_GUARDIA solo ven)
        Route::middleware('role:GUARDIA')->group(function () {
            Route::get('/control', [GuardiaController::class, 'control'])->name('control');
            Route::get('/ingreso', [GuardiaController::class, 'ingreso'])->name('ingreso');
            Route::get('/salida', [GuardiaController::class, 'salida'])->name('salida');

            Route::middleware('guardia.horario')->group(function () {
                Route::post('/ingreso', [GuardiaController::class, 'guardarIngreso'])->name('ingreso.store');
                Route::post('/salida/{id}/confirmar', [GuardiaController::class, 'confirmarSalida'])->name('salida.confirmar');
                Route::post('/gestion', [VehiculoGuardiaController::class, 'store'])->name('gestion.store');
                Route::put('/gestion/{id}', [VehiculoGuardiaController::class, 'update'])->name('gestion.update');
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
