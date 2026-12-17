<?php

namespace App\Modules\Guardia\Repositories;

use App\Models\GuardiaMovimiento;
use App\Modules\Guardia\Contracts\MovimientoRepositoryInterface;
use App\Shared\Repositories\BaseEloquentRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class EloquentMovimientoRepository extends BaseEloquentRepository implements MovimientoRepositoryInterface
{
    protected function getModel(): Model
    {
        return new GuardiaMovimiento();
    }

    public function getVehiculosDentro(array $filtros = []): Collection
    {
        $query = GuardiaMovimiento::where('estado', 'DENTRO');

        if (!empty($filtros['categoria']) && $filtros['categoria'] !== 'Todas') {
            $query->where('categoria', $filtros['categoria']);
        }

        if (!empty($filtros['tipo']) && $filtros['tipo'] !== 'Todos') {
            $query->where('tipo_vehiculo', $filtros['tipo']);
        }

        if (!empty($filtros['q'])) {
            $texto = trim((string) $filtros['q']);
            $query->where(function ($sub) use ($texto) {
                $sub->where('placa', 'ilike', "%{$texto}%")
                    ->orWhere('conductor', 'ilike', "%{$texto}%")
                    ->orWhere('destino', 'ilike', "%{$texto}%");
            });
        }

        return $query->orderByDesc('fecha_ingreso')->get();
    }

    public function contarVehiculosDentro(): int
    {
        return GuardiaMovimiento::where('estado', 'DENTRO')
            ->where('con_vehiculo', true)
            ->count();
    }

    public function contarEnSitioTotal(): int
    {
        return GuardiaMovimiento::where('estado', 'DENTRO')->count();
    }

    public function getMovimientosParaPanel(string $dia, ?string $q = null): Collection
    {
        $query = GuardiaMovimiento::query();
        $texto = trim((string) $q);

        if ($texto !== '') {
            $query->where(function ($sub) use ($texto) {
                $sub->where('placa', 'ilike', "%{$texto}%")
                    ->orWhere('conductor', 'ilike', "%{$texto}%")
                    ->orWhere('destino', 'ilike', "%{$texto}%")
                    ->orWhere('grado', 'ilike', "%{$texto}%")
                    ->orWhere('categoria', 'ilike', "%{$texto}%");
            });
        } else {
            $hoy = now()->toDateString();
            if ($dia === $hoy) {
                $query->where(function ($sub) use ($dia) {
                    $sub->whereDate('fecha_ingreso', $dia)
                        ->orWhere('estado', 'DENTRO');
                });
            } else {
                $query->whereDate('fecha_ingreso', $dia);
            }
        }

        return $query
            ->orderByRaw("CASE WHEN estado = 'DENTRO' THEN 0 ELSE 1 END")
            ->orderByDesc('fecha_ingreso')
            ->limit(250)
            ->get();
    }

    public function buscarAbiertoPorPlacaNormalizada(string $clavePlaca): ?GuardiaMovimiento
    {
        return GuardiaMovimiento::where('estado', 'DENTRO')
            ->where('con_vehiculo', true)
            ->whereNotNull('placa')
            ->whereRaw("REGEXP_REPLACE(UPPER(placa), '[^A-Z0-9]', '', 'g') = ?", [$clavePlaca])
            ->first();
    }

    public function getHistorialFiltrado(array $filtros = []): Collection
    {
        $query = GuardiaMovimiento::query();

        if (!empty($filtros['q'])) {
            $texto = trim((string) $filtros['q']);
            $query->where(function ($sub) use ($texto) {
                $sub->where('placa', 'ilike', "%{$texto}%")
                    ->orWhere('conductor', 'ilike', "%{$texto}%")
                    ->orWhere('destino', 'ilike', "%{$texto}%");
            });
        }

        if (!empty($filtros['categoria']) && $filtros['categoria'] !== 'Todas') {
            $query->where('categoria', $filtros['categoria']);
        }

        if (!empty($filtros['movimiento']) && $filtros['movimiento'] !== 'Todos los movimientos') {
            if ($filtros['movimiento'] === 'Ingresos abiertos') {
                $query->where('estado', 'DENTRO');
            } elseif ($filtros['movimiento'] === 'Movimientos cerrados') {
                $query->where('estado', 'SALIO');
            }
        }

        if (!empty($filtros['desde'])) {
            $query->whereDate('fecha_ingreso', '>=', $filtros['desde']);
        }

        if (!empty($filtros['hasta'])) {
            $query->whereDate('fecha_ingreso', '<=', $filtros['hasta']);
        }

        return $query
            ->orderByRaw("CASE WHEN estado = 'DENTRO' THEN 0 ELSE 1 END")
            ->orderByDesc('fecha_ingreso')
            ->limit(250)
            ->get();
    }

    public function getMetricasHoy(): array
    {
        $hoy = now()->toDateString();
        $ayer = now()->subDay()->toDateString();

        $dentro = GuardiaMovimiento::where('estado', 'DENTRO')
            ->where('con_vehiculo', true)
            ->count();
        $ingresosHoy = GuardiaMovimiento::whereDate('fecha_ingreso', $hoy)->count();
        $ingresosAyer = GuardiaMovimiento::whereDate('fecha_ingreso', $ayer)->count();
        $salidasHoy = GuardiaMovimiento::where('estado', 'SALIO')
            ->whereDate('fecha_salida', $hoy)
            ->count();

        return [
            'dentro' => $dentro,
            'ingresos_hoy' => $ingresosHoy,
            'ingresos_ayer' => $ingresosAyer,
            'salidas_hoy' => $salidasHoy,
        ];
    }

    public function getUltimosMovimientos(int $limit = 5): Collection
    {
        $ingresos = GuardiaMovimiento::orderByDesc('fecha_ingreso')
            ->limit($limit)
            ->get()
            ->map(fn (GuardiaMovimiento $m) => [
                'id' => $m->id,
                'movimiento' => 'Ingreso',
                'placa' => $m->placa_display,
                'conductor' => $m->conductor,
                'categoria' => $m->categoria,
                'hora' => $m->fecha_ingreso->format('H:i'),
                'timestamp' => $m->fecha_ingreso->timestamp,
            ]);

        $salidas = GuardiaMovimiento::where('estado', 'SALIO')
            ->whereNotNull('fecha_salida')
            ->orderByDesc('fecha_salida')
            ->limit($limit)
            ->get()
            ->map(fn (GuardiaMovimiento $m) => [
                'id' => $m->id,
                'movimiento' => 'Salida',
                'placa' => $m->placa_display,
                'conductor' => $m->conductor,
                'categoria' => $m->categoria,
                'hora' => $m->fecha_salida->format('H:i'),
                'timestamp' => $m->fecha_salida->timestamp,
            ]);

        return $ingresos
            ->concat($salidas)
            ->sortByDesc('timestamp')
            ->take($limit)
            ->values();
    }

    public function getMovimientosDelDia(): array
    {
        $hoy = now()->toDateString();

        $ingresos = GuardiaMovimiento::whereDate('fecha_ingreso', $hoy)
            ->orderBy('fecha_ingreso')
            ->get();

        $salidas = GuardiaMovimiento::where('estado', 'SALIO')
            ->whereDate('fecha_salida', $hoy)
            ->orderBy('fecha_salida')
            ->get();

        $dentro = GuardiaMovimiento::where('estado', 'DENTRO')
            ->orderBy('fecha_ingreso')
            ->get();

        return compact('ingresos', 'salidas', 'dentro');
    }
}
