<?php

namespace App\Modules\Guardia\Services;

use App\Models\BeneficiarioTitular;
use App\Models\GuardiaMovimiento;
use App\Models\GuardiaVehiculo;
use App\Models\Particular;
use App\Models\SocioTitular;
use App\Modules\Guardia\Contracts\MovimientoRepositoryInterface;
use App\Modules\Guardia\Contracts\NovedadRepositoryInterface;
use App\Modules\Guardia\Contracts\VehiculoGuardiaRepositoryInterface;
use App\Modules\Guardia\DTOs\RegistrarIngresoDTO;
use App\Modules\Guardia\Support\GuardiaCatalogos;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ControlAccesoService
{
    public const CAPACIDAD_GARAJE = 82;

    public function __construct(
        protected MovimientoRepositoryInterface $movimientoRepo,
        protected VehiculoGuardiaRepositoryInterface $vehiculoRepo,
        protected NovedadRepositoryInterface $novedadRepo,
    ) {}

    public function obtenerResumenDashboard(): array
    {
        $metricas = $this->movimientoRepo->getMetricasHoy();
        $dentro = $metricas['dentro'];
        $disponibles = max(0, self::CAPACIDAD_GARAJE - $dentro);
        $ocupacionPct = (int) round(($dentro / self::CAPACIDAD_GARAJE) * 100);
        $diferenciaAyer = $metricas['ingresos_hoy'] - $metricas['ingresos_ayer'];

        return [
            'capacidad' => self::CAPACIDAD_GARAJE,
            'vehiculos_dentro' => $dentro,
            'disponibles' => $disponibles,
            'ocupacion_pct' => min(100, $ocupacionPct),
            'ingresos_hoy' => $metricas['ingresos_hoy'],
            'diferencia_ayer' => $diferenciaAyer,
            'salidas_hoy' => $metricas['salidas_hoy'],
            'ultimos_movimientos' => $this->movimientoRepo->getUltimosMovimientos(5),
            'novedades_recientes' => $this->novedadRepo->getRecientes(3),
        ];
    }

    public function registrarIngreso(RegistrarIngresoDTO $dto): GuardiaMovimiento
    {
        return DB::transaction(function () use ($dto) {
            $vehiculoRegistrado = null;

            if ($dto->conVehiculo) {
                $dentroActual = $this->movimientoRepo->contarVehiculosDentro();
                if ($dentroActual >= self::CAPACIDAD_GARAJE) {
                    throw new Exception('Capacidad completa: no se permiten nuevos ingresos vehiculares.');
                }

                $clavePlaca = GuardiaVehiculo::clavePlaca((string) $dto->placa);
                if ($clavePlaca !== '') {
                    if ($this->movimientoRepo->buscarAbiertoPorPlacaNormalizada($clavePlaca)) {
                        throw new Exception("La placa {$dto->placa} ya tiene un ingreso abierto.");
                    }

                    $vehiculoRegistrado = $this->vehiculoRepo->buscarPorPlacaNormalizada($clavePlaca);
                }
            }

            return $this->movimientoRepo->create([
                'vehiculo_id' => $vehiculoRegistrado?->id,
                'persona_id' => $dto->personaId ?? $vehiculoRegistrado?->persona_id,
                'usuario_ingreso_id' => $dto->usuarioIngresoId,
                'con_vehiculo' => $dto->conVehiculo,
                'placa' => $dto->conVehiculo ? $dto->placa : null,
                'conductor' => $dto->conductor,
                'grado' => $dto->grado ?: 'Civil',
                'categoria' => $dto->categoria,
                'tipo_vehiculo' => $dto->conVehiculo ? $dto->tipoVehiculo : 'Peatonal',
                'destino' => $dto->destino,
                'telefono' => $dto->telefono ?: $vehiculoRegistrado?->telefono,
                'carnet_ci' => $dto->carnetCi,
                'observaciones' => $dto->observaciones,
                'fecha_ingreso' => now(),
                'estado' => 'DENTRO',
            ]);
        });
    }

    public function registrarSalida(int $movimientoId, ?int $usuarioId = null): GuardiaMovimiento
    {
        return DB::transaction(function () use ($movimientoId, $usuarioId) {
            /** @var GuardiaMovimiento|null $movimiento */
            $movimiento = $this->movimientoRepo->find($movimientoId);

            if (!$movimiento || $movimiento->estado !== 'DENTRO') {
                throw new Exception('No se puede registrar la salida: el vehículo ya no está dentro.');
            }

            $ahora = now();
            if ($ahora->lt($movimiento->fecha_ingreso)) {
                throw new Exception('La hora de salida no puede ser anterior a la hora de ingreso.');
            }

            $duracion = GuardiaMovimiento::formatearDuracion($movimiento->fecha_ingreso, $ahora);

            $movimiento->update([
                'estado' => 'SALIO',
                'fecha_salida' => $ahora,
                'duracion_texto' => $duracion,
                'usuario_salida_id' => $usuarioId,
            ]);

            return $movimiento->fresh();
        });
    }

    public function buscarPersonasCarnetizacion(string $termino, ?string $modo = null): Collection
    {
        $terminoLimpio = trim($termino);
        if ($terminoLimpio === '') {
            return collect();
        }

        $ciLimpio = preg_replace('/[.\s-]/', '', $terminoLimpio);
        $resultados = collect();

        if ($modo === null || $modo === 'Socio') {
            $socios = SocioTitular::with(['persona', 'gradoRel'])
                ->whereHas('persona', function ($q) use ($terminoLimpio, $ciLimpio) {
                    $q->where('ci', 'ilike', "%{$ciLimpio}%")
                        ->orWhereRaw("CONCAT_WS(' ', nombres, paterno, materno) ILIKE ?", ["%{$terminoLimpio}%"])
                        ->orWhereRaw("CONCAT_WS(' ', paterno, materno, nombres) ILIKE ?", ["%{$terminoLimpio}%"]);
                })
                ->limit(10)
                ->get()
                ->map(function (SocioTitular $socio) {
                    return [
                        'persona_id' => $socio->persona_id,
                        'ci' => $socio->persona?->ci_completo ?? 'S/CI',
                        'nombre' => $socio->persona?->nombre_completo ?? 'Sin nombre',
                        'telefono' => $socio->persona?->telf_cel ?? '',
                        'modo' => 'Socio',
                        'categoria' => 'Socio',
                        'grado' => GuardiaCatalogos::normalizarGrado($socio->gradoRel?->nombre),
                        'estado' => $socio->estado_socio ?? 'ACTIVO',
                        'detalle' => trim(($socio->gradoRel?->abreviatura ?? '') . ' · Socio Titular'),
                    ];
                });

            $resultados = $resultados->concat($socios);
        }

        if ($modo === null || $modo === 'Beneficiario') {
            $beneficiarios = BeneficiarioTitular::with(['persona', 'parentescoRel'])
                ->whereHas('persona', function ($q) use ($terminoLimpio, $ciLimpio) {
                    $q->where('ci', 'ilike', "%{$ciLimpio}%")
                        ->orWhereRaw("CONCAT_WS(' ', nombres, paterno, materno) ILIKE ?", ["%{$terminoLimpio}%"])
                        ->orWhereRaw("CONCAT_WS(' ', paterno, materno, nombres) ILIKE ?", ["%{$terminoLimpio}%"]);
                })
                ->limit(10)
                ->get()
                ->map(function (BeneficiarioTitular $ben) {
                    return [
                        'persona_id' => $ben->persona_id,
                        'ci' => $ben->persona?->ci_completo ?? 'S/CI',
                        'nombre' => $ben->persona?->nombre_completo ?? 'Sin nombre',
                        'telefono' => $ben->persona?->telf_cel ?? '',
                        'modo' => 'Beneficiario',
                        'categoria' => 'Beneficiario',
                        'grado' => 'Civil',
                        'estado' => $ben->estado_beneficiario ?? 'ACTIVO',
                        'detalle' => trim(($ben->parentescoRel?->nombre ?? 'Beneficiario')),
                    ];
                });

            $resultados = $resultados->concat($beneficiarios);
        }

        if ($modo === null || $modo === 'Particular') {
            $particulares = Particular::with('persona')
                ->where(function ($q) use ($terminoLimpio, $ciLimpio) {
                    $q->where('codigo_particular', 'ilike', "%{$terminoLimpio}%")
                        ->orWhereHas('persona', function ($sub) use ($terminoLimpio, $ciLimpio) {
                            $sub->where('ci', 'ilike', "%{$ciLimpio}%")
                                ->orWhereRaw("CONCAT_WS(' ', nombres, paterno, materno) ILIKE ?", ["%{$terminoLimpio}%"])
                                ->orWhereRaw("CONCAT_WS(' ', paterno, materno, nombres) ILIKE ?", ["%{$terminoLimpio}%"]);
                        });
                })
                ->limit(10)
                ->get()
                ->map(function (Particular $part) {
                    return [
                        'persona_id' => $part->persona_id,
                        'ci' => $part->persona?->ci_completo ?? 'S/CI',
                        'nombre' => $part->persona?->nombre_completo ?? 'Sin nombre',
                        'telefono' => $part->persona?->telf_cel ?? '',
                        'modo' => 'Particular',
                        'categoria' => 'Particular',
                        'grado' => 'Civil',
                        'estado' => $part->estado ?? 'ACTIVO',
                        'detalle' => trim('Particular · ' . ($part->codigo_particular ?? 'Base de datos')),
                    ];
                });

            $resultados = $resultados->concat($particulares);
        }

        return $resultados->take(12)->values();
    }

    public function buscarPorPlaca(string $placa): array
    {
        $clave = GuardiaVehiculo::clavePlaca($placa);
        if ($clave === '') {
            return ['vehiculo' => null, 'sugerencia_persona' => null];
        }

        $vehiculo = $this->vehiculoRepo->buscarPorPlacaNormalizada($clave);
        if (!$vehiculo) {
            return ['vehiculo' => null, 'sugerencia_persona' => null];
        }

        $personaSugerida = $this->buscarPersonasCarnetizacion($vehiculo->propietario_vigente)->first();

        return [
            'vehiculo' => [
                'id' => $vehiculo->id,
                'placa' => $vehiculo->placa,
                'tipo' => $vehiculo->tipo,
                'marca' => $vehiculo->marca,
                'modelo' => $vehiculo->modelo,
                'color' => $vehiculo->color,
                'propietario_vigente' => $vehiculo->propietario_vigente,
                'telefono' => $vehiculo->telefono ?? '',
                'grado' => GuardiaCatalogos::normalizarGrado($vehiculo->grado),
                'conductores_autorizados' => $vehiculo->conductores_autorizados ?? [],
            ],
            'sugerencia_persona' => $personaSugerida,
        ];
    }
}
