<?php

namespace App\Modules\Guardia\Services;

use App\Models\GuardiaInformeTurno;
use App\Models\GuardiaMovimiento;
use App\Models\GuardiaNovedad;
use App\Models\GuardiaRelevo;
use App\Models\GuardiaTurno;
use App\Models\User;
use App\Modules\Guardia\Contracts\MovimientoRepositoryInterface;
use App\Modules\Guardia\Contracts\NovedadRepositoryInterface;
use App\Modules\Guardia\Contracts\TurnoRelevoRepositoryInterface;
use App\Modules\Guardia\DTOs\GuardarRelevoDTO;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TurnoCierreService
{
    public function __construct(
        protected TurnoRelevoRepositoryInterface $turnoRepo,
        protected MovimientoRepositoryInterface $movimientoRepo,
        protected NovedadRepositoryInterface $novedadRepo,
    ) {}

    public function turnoActualInfo(): array
    {
        $hora = now()->hour;

        if ($hora >= 7 && $hora < 15) {
            return ['codigo' => 'MANANA', 'label' => 'Turno mañana', 'time' => '07:00 – 15:00', 'index' => 0];
        }

        if ($hora >= 15 && $hora < 23) {
            return ['codigo' => 'TARDE', 'label' => 'Turno tarde', 'time' => '15:00 – 23:00', 'index' => 1];
        }

        return ['codigo' => 'NOCHE', 'label' => 'Turno noche', 'time' => '23:00 – 07:00', 'index' => 2];
    }

    public function horarioTextoTurno(string $turnoNombre): string
    {
        $hoyTexto = now()->locale('es')->isoFormat('DD MMM YYYY');

        if ($turnoNombre !== 'Turno noche') {
            $rango = $turnoNombre === 'Turno mañana' ? '07:00 – 15:00' : '15:00 – 23:00';
            return "{$hoyTexto} · {$rango}";
        }

        $ahora = now();
        $inicio = $ahora->copy();
        $fin = $ahora->copy();

        if ($ahora->hour < 7) {
            $inicio->subDay();
        } else {
            $fin->addDay();
        }

        return $inicio->locale('es')->isoFormat('DD MMM YYYY') . ', 23:00 – ' . $fin->locale('es')->isoFormat('DD MMM YYYY') . ', 07:00';
    }

    public function asignarGuardia(string $codigo, string $guardiaNombre): GuardiaTurno
    {
        if ($guardiaNombre === 'Por asignar' || trim($guardiaNombre) === '') {
            return $this->turnoRepo->actualizarGuardiaTurno($codigo, 'Por asignar', null);
        }

        $user = User::where('name', $guardiaNombre)->where('rol', 'GUARDIA')->first();

        if ($user) {
            GuardiaTurno::where('user_id', $user->id)
                ->where('codigo', '!=', $codigo)
                ->update([
                    'user_id' => null,
                    'guardia_asignado' => 'Por asignar',
                ]);
        }

        return $this->turnoRepo->actualizarGuardiaTurno($codigo, $user?->name ?? $guardiaNombre, $user?->id);
    }

    public function registrarRelevo(GuardarRelevoDTO $dto): GuardiaRelevo
    {
        return $this->turnoRepo->crearRelevo([
            'guardia_saliente' => $dto->guardiaSaliente,
            'guardia_entrante' => $dto->guardiaEntrante,
            'observaciones' => $dto->observaciones,
            'novedades_importantes' => $dto->novedadesImportantes,
            'fecha_entrega' => now(),
            'fecha_recepcion' => now(),
            'user_id' => $dto->userId,
        ]);
    }

    public function generarInformeCierre(
        string $guardiaSaliente,
        string $guardiaEntrante,
        ?string $observaciones = null,
        ?string $novedadesImportantes = null,
        ?int $userId = null,
        ?int $rectificaInformeId = null,
    ): GuardiaInformeTurno {
        return DB::transaction(function () use (
            $guardiaSaliente,
            $guardiaEntrante,
            $observaciones,
            $novedadesImportantes,
            $userId,
            $rectificaInformeId
        ) {
            $anio = now()->year;
            $original = $rectificaInformeId ? $this->turnoRepo->buscarInforme($rectificaInformeId) : null;

            if ($rectificaInformeId && !$original) {
                throw new Exception('El informe original a rectificar no existe.');
            }

            $usuarioCierre = $userId ? User::find($userId) : null;
            $esSalonero = ($usuarioCierre?->isGuardiaSalonero() ?? false)
                || ($original?->turno === 'Turno Salonero');

            $turnoActual = $esSalonero
                ? ['codigo' => 'SALONERO', 'label' => 'Turno Salonero', 'time' => '08:30 – 17:30', 'index' => 3]
                : $this->turnoActualInfo();

            if ($original) {
                $rectificaciones = $this->turnoRepo->contarRectificaciones($original->numero) + 1;
                $numero = sprintf('%s-R%02d', $original->numero, $rectificaciones);
                $observacionesTexto = 'Rectificación adicional: ' . ($observaciones ?: 'Aclaración administrativa del cierre.');
            } else {
                $secuencia = $this->turnoRepo->siguienteSecuenciaInforme($anio);
                $numero = sprintf('COE-GG-%d-%04d', $anio, $secuencia);
                $observacionesTexto = $observaciones;
            }

            $novedadesDia = $this->novedadRepo->getDelDia();
            if ($esSalonero) {
                $novedadesDia = $novedadesDia->filter(function (GuardiaNovedad $n) use ($userId) {
                    return ($userId && (int) $n->user_id === (int) $userId)
                        || ($n->usuario?->rol === 'GUARDIA_SALONERO');
                })->values();
            }

            if ($esSalonero) {
                $ingresosSnap = [];
                $salidasSnap = [];
                $dentroSnap = [];
            } else {
                $movimientosDia = $this->movimientoRepo->getMovimientosDelDia();

                $ingresosSnap = $movimientosDia['ingresos']->map(fn (GuardiaMovimiento $m) => [
                    'hora' => $m->fecha_ingreso->format('H:i'),
                    'placa' => $m->placa_display,
                    'conductor' => $m->conductor,
                    'categoria' => $m->categoria,
                    'destino' => $m->destino,
                ])->values()->all();

                $salidasSnap = $movimientosDia['salidas']->map(fn (GuardiaMovimiento $m) => [
                    'hora' => $m->fecha_salida?->format('H:i') ?? '—',
                    'placa' => $m->placa_display,
                    'conductor' => $m->conductor,
                    'duracion' => $m->duracion_texto ?? $m->permanencia_actual,
                ])->values()->all();

                $dentroSnap = $movimientosDia['dentro']->map(fn (GuardiaMovimiento $m) => [
                    'placa' => $m->placa_display,
                    'conductor' => $m->conductor,
                    'ingreso' => $m->fecha_ingreso->format('H:i'),
                    'destino' => $m->destino,
                ])->values()->all();
            }

            $novedadesSnap = $novedadesDia->map(fn (GuardiaNovedad $n) => [
                'hora' => $n->fecha_registro->format('H:i'),
                'tipo' => $n->tipo,
                'descripcion' => $n->descripcion,
                'responsable' => $n->responsable,
                'foto' => $n->foto_comprimida,
            ])->values()->all();

            $huella = strtoupper(
                substr(hash('sha256', $numero . '|' . now()->toIso8601String() . '|' . Str::uuid()), 0, 4)
                . '-' . Str::upper(Str::random(4))
                . '-' . Str::upper(Str::random(4))
                . '-COE'
            );

            $horarioTexto = $esSalonero
                ? now()->locale('es')->isoFormat('DD MMM YYYY') . ' · 08:30 – 17:30'
                : $this->horarioTextoTurno($turnoActual['label']);

            return $this->turnoRepo->crearInforme([
                'numero' => $numero,
                'fecha_cierre' => now()->toDateString(),
                'turno' => $original?->turno ?? $turnoActual['label'],
                'horario_texto' => $original?->horario_texto ?? $horarioTexto,
                'guardia_saliente' => $guardiaSaliente,
                'guardia_entrante' => $guardiaEntrante,
                'hora_cierre' => now()->format('H:i'),
                'generado_en' => now()->locale('es')->isoFormat('DD MMM YYYY · HH:mm'),
                'estado_documento' => 'Cerrado – Documento definitivo',
                'estado_notificacion' => 'Enviado',
                'destinatario' => 'guardias@coe.bo',
                'whatsapp_enviado' => false,
                'huella_digital' => $huella,
                'observaciones' => $observacionesTexto,
                'novedades_importantes' => $novedadesImportantes,
                'ingresos_snapshot' => $ingresosSnap,
                'salidas_snapshot' => $salidasSnap,
                'vehiculos_dentro_snapshot' => $dentroSnap,
                'novedades_snapshot' => $novedadesSnap,
                'rectifica_numero' => $original?->numero,
                'user_id' => $userId,
            ]);
        });
    }

    public function reintentarEnvio(int $informeId): GuardiaInformeTurno
    {
        return $this->turnoRepo->actualizarEstadoInforme($informeId, [
            'estado_notificacion' => 'Enviado',
        ]);
    }

    public function marcarWhatsappEnviado(int $informeId): GuardiaInformeTurno
    {
        return $this->turnoRepo->actualizarEstadoInforme($informeId, [
            'whatsapp_enviado' => true,
        ]);
    }

    public function datosInicialesRelevo(?User $user = null): array
    {
        $turnos = $this->turnoRepo->listarTurnos();
        $actualInfo = $this->turnoActualInfo();
        $siguienteCodigo = match ($actualInfo['codigo']) {
            'MANANA' => 'TARDE',
            'TARDE' => 'NOCHE',
            default => 'MANANA',
        };
        $turnoSiguiente = $turnos->firstWhere('codigo', $siguienteCodigo);
        $entranteNombre = $turnoSiguiente?->guardia_asignado && $turnoSiguiente->guardia_asignado !== 'Por asignar'
            ? $turnoSiguiente->guardia_asignado
            : 'Por definir';

        $salienteNombre = $user?->name ?: ($turnos->firstWhere('codigo', $actualInfo['codigo'])?->guardia_asignado ?: 'Guardia de turno');

        $dentro = $this->movimientoRepo->getVehiculosDentro();
        $conVehiculo = $dentro->where('con_vehiculo', true);
        $motos = $conVehiculo->where('tipo_vehiculo', 'Motocicleta');
        $vehiculosNoMoto = $conVehiculo->where('tipo_vehiculo', '!=', 'Motocicleta');
        $vehiculosCoe = $conVehiculo->filter(function (GuardiaMovimiento $m) {
            return in_array($m->categoria, ['Institucional', 'COE'], true)
                || $m->tipo_vehiculo === 'Institucional';
        });

        $coeDetalles = $vehiculosCoe->map(function (GuardiaMovimiento $m) {
            $etiqueta = $m->placa_display && $m->placa_display !== 'Sin placa'
                ? $m->placa_display
                : ($m->conductor ?: 'Vehículo COE');
            $lugar = $m->destino ? " (se encuentra parqueado en {$m->destino})" : ' (se encuentra parqueado)';

            return $etiqueta . $lugar;
        })->values()->all();

        $codigoTurnoUsuario = $user?->fresh(['guardiaTurno'])?->guardiaTurno?->codigo ?? $actualInfo['codigo'];
        $horaFinTurno = $user?->isGuardiaSalonero()
            ? '17:30'
            : match ($codigoTurnoUsuario) {
                'MANANA' => '15:00',
                'TARDE' => '23:00',
                'NOCHE' => '07:00',
                default => now()->format('H:i'),
            };

        $fechaCorta = strtoupper(str_replace('.', '', now()->locale('es')->isoFormat('D- MMM-YY')));

        return [
            'fecha_texto' => now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY'),
            'fecha_corta' => $fechaCorta,
            'hora_relevo' => $horaFinTurno,
            'personal_saliente' => "Sr. ( {$salienteNombre} )",
            'personal_entrante' => "Sr. ( {$entranteNombre} )",
            'fiscal_servicio' => 'Sof. Hilari',
            'personal_nota' => 'Sin novedad',
            'puerta_peatonal' => 'ingreso peatonal abierto',
            'camaras_texto' => 'Todas las 42 cámaras se encuentran funcionando correctamente',
            'instalaciones_encabezado' => 'Todas las instalaciones se encuentran sin novedad',
            'instalaciones_detalles_texto' => implode("\n", [
                'salón estrella dorada sin novedad',
                'salón estrella plateada sin novedad',
                'jardín parrillero sin novedad',
                'salón infantil sin novedad',
                'salón alto de la alianza sin novedad',
                'salón reposo del guerrero sin novedad',
                'snack cerrado',
                'karaoke cerrado',
            ]),
            'vehiculos_parqueados' => $vehiculosNoMoto->count(),
            'parqueos_libres' => max(0, ControlAccesoService::CAPACIDAD_GARAJE - $conVehiculo->count()),
            'vehiculos_coe' => $vehiculosCoe->count(),
            'vehiculos_coe_detalles_texto' => implode("\n", $coeDetalles),
            'motos_parqueados' => $motos->count(),
            'areas_funcionamiento' => [
                ['nombre' => 'Piscina', 'activa' => true],
                ['nombre' => 'Cancha Polifuncional', 'activa' => false],
                ['nombre' => 'Sauna', 'activa' => false],
                ['nombre' => 'Gimnasio', 'activa' => true],
                ['nombre' => 'Fronton', 'activa' => false],
            ],
            'eventos_salones' => [
                ['nombre' => 'Salón Dorado', 'estado' => 'sin novedad'],
                ['nombre' => 'salón ingavi', 'estado' => 'Sin novedad'],
                ['nombre' => 'Salón Plateado', 'estado' => 'Sin novedad'],
                ['nombre' => 'Jardín Parrillero', 'estado' => 'Sin novedad'],
                ['nombre' => '*Parrillero Infantil', 'estado' => 'sin novedad'],
                ['nombre' => 'Reposo del Guerrero', 'estado' => 'sin novedad'],
                ['nombre' => 'Salón Alto de la Alianza', 'estado' => 'sin novedad'],
            ],
            'eventos_otras_areas' => [
                ['nombre' => 'Karaoke', 'estado' => 'cerrado'],
                ['nombre' => 'Snack', 'estado' => 'cerrado'],
            ],
            'consignas_texto' => 'De 19:00 a 07:00 se deberá utilizar el retén metálico y habilitar únicamente el carril con brazo mecánico para el ingreso y salida vehicular.',
        ];
    }
}
