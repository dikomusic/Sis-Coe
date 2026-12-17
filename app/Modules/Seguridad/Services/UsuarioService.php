<?php

namespace App\Modules\Seguridad\Services;

use App\Models\GuardiaTurno;
use App\Models\User;
use App\Modules\Seguridad\Contracts\UsuarioRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class UsuarioService
{
    public const TURNOS_BASE = [
        'MANANA' => ['nombre' => 'Turno mañana', 'horario' => '07:00 – 15:00', 'orden' => 1],
        'TARDE' => ['nombre' => 'Turno tarde', 'horario' => '15:00 – 23:00', 'orden' => 2],
        'NOCHE' => ['nombre' => 'Turno noche', 'horario' => '23:00 – 07:00', 'orden' => 3],
    ];

    public const CACHE_TURNOS_KEY = 'seguridad_guardia_turnos_base';

    public static function asegurarTurnosBase(): void
    {
        if (!Schema::hasTable('guardia_turnos')) {
            return;
        }

        if (GuardiaTurno::whereIn('codigo', array_keys(self::TURNOS_BASE))->count() === count(self::TURNOS_BASE)) {
            return;
        }

        foreach (self::TURNOS_BASE as $codigo => $def) {
            GuardiaTurno::firstOrCreate(
                ['codigo' => $codigo],
                [
                    'nombre' => $def['nombre'],
                    'horario' => $def['horario'],
                    'orden' => $def['orden'],
                    'guardia_asignado' => 'Por asignar',
                    'user_id' => null,
                ]
            );
        }

        Cache::forget(self::CACHE_TURNOS_KEY);
    }

    public static function obtenerTurnosBaseCacheados(): Collection
    {
        return Cache::remember(self::CACHE_TURNOS_KEY, 3600, function () {
            if (!Schema::hasTable('guardia_turnos')) {
                return collect();
            }

            self::asegurarTurnosBase();

            return GuardiaTurno::orderBy('orden')->get(['id', 'codigo', 'nombre', 'horario', 'orden']);
        });
    }

    public function __construct(
        protected UsuarioRepositoryInterface $usuarioRepo
    ) {}

    public function registrarUsuario(array $datos, ?string $turnoCodigo = null): User
    {
        return DB::transaction(function () use ($datos, $turnoCodigo) {
            $datos['password'] = Hash::make($datos['password']);
            $datos['rol'] = strtoupper(trim($datos['rol']));
            $user = $this->usuarioRepo->crear($datos);

            $this->sincronizarTurnoGuardia($user, $turnoCodigo);

            return $user->fresh('guardiaTurno');
        });
    }

    public function actualizarUsuario(int $id, array $datos, ?string $turnoCodigo = null): User
    {
        return DB::transaction(function () use ($id, $datos, $turnoCodigo) {
            $payload = [
                'name' => trim((string) $datos['name']),
                'email' => trim((string) $datos['email']),
                'rol' => strtoupper(trim((string) $datos['rol'])),
            ];

            if (array_key_exists('acceso_hasta', $datos)) {
                $payload['acceso_hasta'] = $datos['acceso_hasta'];
            }

            if (!empty($datos['password'])) {
                $payload['password'] = Hash::make($datos['password']);
            }

            $user = $this->usuarioRepo->actualizar($id, $payload);
            $this->sincronizarTurnoGuardia($user, $turnoCodigo);

            return $user->fresh('guardiaTurno');
        });
    }

    public function asignarTurnoGuardia(int $userId, ?string $turnoCodigo = null): User
    {
        return DB::transaction(function () use ($userId, $turnoCodigo) {
            $user = User::findOrFail($userId);
            $this->sincronizarTurnoGuardia($user, $turnoCodigo ?? '');

            return $user->fresh('guardiaTurno');
        });
    }

    public function eliminarUsuario(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            if (Schema::hasTable('guardia_turnos')) {
                GuardiaTurno::where('user_id', $id)->update([
                    'user_id' => null,
                    'guardia_asignado' => 'Por asignar',
                ]);
            }

            return $this->usuarioRepo->eliminar($id);
        });
    }

    public function actualizarPassword(int $id, string $nuevaPassword): User
    {
        return $this->usuarioRepo->actualizar($id, [
            'password' => Hash::make($nuevaPassword),
        ]);
    }

    protected function sincronizarTurnoGuardia(User $user, ?string $turnoCodigo = null): void
    {
        if (!Schema::hasTable('guardia_turnos')) {
            return;
        }

        if ($user->rol !== 'GUARDIA') {
            GuardiaTurno::where('user_id', $user->id)->update([
                'user_id' => null,
                'guardia_asignado' => 'Por asignar',
            ]);
            return;
        }

        if ($turnoCodigo === null) {
            GuardiaTurno::where('user_id', $user->id)->update([
                'guardia_asignado' => $user->name,
            ]);
            return;
        }

        $codigo = strtoupper(trim($turnoCodigo));

        GuardiaTurno::where('user_id', $user->id)
            ->when($codigo !== '' && $codigo !== 'NONE', fn ($q) => $q->where('codigo', '!=', $codigo))
            ->update([
                'user_id' => null,
                'guardia_asignado' => 'Por asignar',
            ]);

        if (isset(self::TURNOS_BASE[$codigo])) {
            $def = self::TURNOS_BASE[$codigo];
            GuardiaTurno::updateOrCreate(
                ['codigo' => $codigo],
                [
                    'nombre' => $def['nombre'],
                    'horario' => $def['horario'],
                    'orden' => $def['orden'],
                    'user_id' => $user->id,
                    'guardia_asignado' => $user->name,
                ]
            );
        }

        Cache::forget(self::CACHE_TURNOS_KEY);
    }
}
