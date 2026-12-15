<?php

namespace App\Modules\Guardia\Repositories;

use App\Models\GuardiaInformeTurno;
use App\Models\GuardiaRelevo;
use App\Models\GuardiaTurno;
use App\Modules\Guardia\Contracts\TurnoRelevoRepositoryInterface;
use App\Modules\Seguridad\Services\UsuarioService;
use App\Shared\Repositories\BaseEloquentRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class EloquentTurnoRelevoRepository extends BaseEloquentRepository implements TurnoRelevoRepositoryInterface
{
    protected function getModel(): Model
    {
        return new GuardiaTurno();
    }

    public function listarTurnos(): Collection
    {
        UsuarioService::asegurarTurnosBase();

        return GuardiaTurno::with('usuario')->orderBy('orden')->get()->each(function (GuardiaTurno $turno) {
            if ($turno->usuario && $turno->guardia_asignado !== $turno->usuario->name) {
                $turno->guardia_asignado = $turno->usuario->name;
                $turno->saveQuietly();
            }
        });
    }

    public function actualizarGuardiaTurno(string $codigo, string $guardiaNombre, ?int $userId = null): GuardiaTurno
    {
        UsuarioService::asegurarTurnosBase();

        $turno = GuardiaTurno::where('codigo', $codigo)->firstOrFail();
        $turno->update([
            'guardia_asignado' => $guardiaNombre,
            'user_id' => $userId,
        ]);

        return $turno;
    }

    public function listarRelevos(int $limit = 20): Collection
    {
        return GuardiaRelevo::orderByDesc('fecha_recepcion')
            ->limit($limit)
            ->get();
    }

    public function crearRelevo(array $datos): GuardiaRelevo
    {
        return GuardiaRelevo::create($datos);
    }

    public function listarInformes(array $filtros = []): Collection
    {
        $query = GuardiaInformeTurno::query();

        if (!empty($filtros['fecha'])) {
            $query->whereDate('fecha_cierre', $filtros['fecha']);
        }

        if (!empty($filtros['turno']) && $filtros['turno'] !== 'Todos los turnos') {
            $query->where('turno', $filtros['turno']);
        }

        if (!empty($filtros['guardia']) && $filtros['guardia'] !== 'Todos los guardias') {
            $query->where('guardia_saliente', $filtros['guardia']);
        }

        return $query->orderByDesc('id')->get();
    }

    public function buscarInforme(int $id): ?GuardiaInformeTurno
    {
        return GuardiaInformeTurno::find($id);
    }

    public function crearInforme(array $datos): GuardiaInformeTurno
    {
        return GuardiaInformeTurno::create($datos);
    }

    public function actualizarEstadoInforme(int $id, array $datos): GuardiaInformeTurno
    {
        $informe = GuardiaInformeTurno::findOrFail($id);
        $informe->update($datos);

        return $informe;
    }

    public function siguienteSecuenciaInforme(int $anio): int
    {
        $numeros = GuardiaInformeTurno::whereYear('fecha_cierre', $anio)
            ->whereNull('rectifica_numero')
            ->lockForUpdate()
            ->pluck('numero');

        $maxSecuencia = 0;
        foreach ($numeros as $numero) {
            if (preg_match('/-(\d+)$/', (string) $numero, $coincidencia)) {
                $maxSecuencia = max($maxSecuencia, (int) $coincidencia[1]);
            }
        }

        return max($numeros->count(), $maxSecuencia) + 1;
    }

    public function contarRectificaciones(string $numeroOriginal): int
    {
        $numeros = GuardiaInformeTurno::where('rectifica_numero', $numeroOriginal)
            ->lockForUpdate()
            ->pluck('numero');

        $maxRect = 0;
        foreach ($numeros as $numero) {
            if (preg_match('/-R(\d+)$/', (string) $numero, $coincidencia)) {
                $maxRect = max($maxRect, (int) $coincidencia[1]);
            }
        }

        return max($numeros->count(), $maxRect);
    }
}
