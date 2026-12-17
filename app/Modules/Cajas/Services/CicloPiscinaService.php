<?php

namespace App\Modules\Cajas\Services;

use App\Models\CicloPiscina;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CicloPiscinaService
{
    public const CACHE_KEY = 'ciclo_piscina_activo';

    public function obtenerCicloActivo(): ?CicloPiscina
    {
        return Cache::remember(self::CACHE_KEY, 3600, function () {
            return CicloPiscina::where('activo', true)
                ->latest('id')
                ->first();
        });
    }

    public function obtenerCicloActivoArray(): ?array
    {
        return $this->obtenerCicloActivo()?->toFrontendArray();
    }

    public function listarCiclos(int $limite = 10): Collection
    {
        return CicloPiscina::orderByDesc('activo')
            ->orderByDesc('fecha_inicio')
            ->limit($limite)
            ->get();
    }

    /**
     * Crea o actualiza un ciclo oficial de 4 semanas de piscina y opcionalmente lo activa.
     */
    public function guardarCiclo(array $datos, int $usuarioId): CicloPiscina
    {
        return DB::transaction(function () use ($datos, $usuarioId) {
            $activar = (bool) ($datos['activar'] ?? true);

            if ($activar) {
                CicloPiscina::where('activo', true)->update(['activo' => false]);
            }

            $payload = [
                'nombre'       => mb_strtoupper(trim((string) $datos['nombre']), 'UTF-8'),
                'fecha_inicio' => $datos['fecha_inicio'],
                'fecha_fin'    => $datos['fecha_fin'],
                'observacion'  => $datos['observacion'] ?? null,
                'activo'       => $activar,
                'usuario_id'   => $usuarioId,
            ];

            if (!empty($datos['ciclo_id'])) {
                $ciclo = CicloPiscina::findOrFail((int) $datos['ciclo_id']);
                $ciclo->update($payload);
            } else {
                $ciclo = CicloPiscina::create($payload);
            }

            // Garantizar que siempre haya al menos un ciclo activo si existía
            if (!CicloPiscina::where('activo', true)->exists()) {
                $ciclo->update(['activo' => true]);
            }

            $this->limpiarCache();

            return $ciclo->fresh();
        });
    }

    /**
     * Activa un ciclo existente en 1 clic.
     */
    public function activarCiclo(int $cicloId): CicloPiscina
    {
        return DB::transaction(function () use ($cicloId) {
            $ciclo = CicloPiscina::findOrFail($cicloId);
            CicloPiscina::where('activo', true)->update(['activo' => false]);
            $ciclo->update(['activo' => true]);

            $this->limpiarCache();

            return $ciclo->fresh();
        });
    }

    /**
     * Genera y activa automáticamente el siguiente ciclo de 4 semanas (+28 días respecto al actual).
     */
    public function avanzarSiguienteCiclo(int $usuarioId): CicloPiscina
    {
        $actual = $this->obtenerCicloActivo();

        if ($actual && $actual->fecha_inicio && $actual->fecha_fin) {
            $nuevoInicio = $actual->fecha_inicio->copy()->addDays(28);
            $nuevoFin = $actual->fecha_fin->copy()->addDays(28);
        } else {
            $nuevoInicio = Carbon::now()->startOfMonth();
            while ((int) $nuevoInicio->dayOfWeek !== 2) {
                $nuevoInicio->addDay();
            }
            $nuevoFin = $nuevoInicio->copy()->addDays(25);
        }

        $meses = [
            1 => 'ENERO', 2 => 'FEBRERO', 3 => 'MARZO', 4 => 'ABRIL',
            5 => 'MAYO', 6 => 'JUNIO', 7 => 'JULIO', 8 => 'AGOSTO',
            9 => 'SEPTIEMBRE', 10 => 'OCTUBRE', 11 => 'NOVIEMBRE', 12 => 'DICIEMBRE',
        ];
        $nombre = 'CICLO ' . ($meses[(int) $nuevoInicio->month] ?? 'PISCINA') . ' ' . $nuevoInicio->year;

        // Si ya existe otro ciclo con el mismo mes/año, diferenciarlo por rango
        if (CicloPiscina::where('nombre', $nombre)->exists()) {
            $nombre .= ' (' . $nuevoInicio->format('d/m') . ')';
        }

        return $this->guardarCiclo([
            'nombre'       => $nombre,
            'fecha_inicio' => $nuevoInicio->toDateString(),
            'fecha_fin'    => $nuevoFin->toDateString(),
            'observacion'  => 'Ciclo de 4 semanas generado automáticamente (+28 días).',
            'activar'      => true,
        ], $usuarioId);
    }

    public function limpiarCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
