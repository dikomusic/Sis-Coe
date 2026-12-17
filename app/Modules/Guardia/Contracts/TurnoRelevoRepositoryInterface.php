<?php

namespace App\Modules\Guardia\Contracts;

use App\Models\GuardiaInformeTurno;
use App\Models\GuardiaRelevo;
use App\Models\GuardiaTurno;
use App\Shared\Contracts\BaseRepositoryInterface;
use Illuminate\Support\Collection;

interface TurnoRelevoRepositoryInterface extends BaseRepositoryInterface
{
    public function listarTurnos(): Collection;
    public function actualizarGuardiaTurno(string $codigo, string $guardiaNombre, ?int $userId = null): GuardiaTurno;
    public function listarRelevos(int $limit = 20): Collection;
    public function crearRelevo(array $datos): GuardiaRelevo;
    public function listarInformes(array $filtros = []): Collection;
    public function buscarInforme(int $id): ?GuardiaInformeTurno;
    public function crearInforme(array $datos): GuardiaInformeTurno;
    public function actualizarEstadoInforme(int $id, array $datos): GuardiaInformeTurno;
    public function siguienteSecuenciaInforme(int $anio): int;
    public function contarRectificaciones(string $numeroOriginal): int;
}
