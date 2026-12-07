<?php

namespace App\Modules\Credenciales\Repositories;

use App\Shared\Repositories\BaseEloquentRepository;
use App\Modules\Credenciales\Contracts\CredencialRepositoryInterface;
use App\Models\BeneficiarioTitular;
use App\Models\Credencial;
use App\Models\SocioTitular;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class EloquentCredencialRepository extends BaseEloquentRepository implements CredencialRepositoryInterface
{
    protected function getModel(): Model
    {
        return new Credencial();
    }

    public function obtenerUltimaPorEntidad(string $entidadType, int $entidadId): ?Credencial
    {
        $personaId = $this->resolverPersonaId($entidadType, $entidadId);
        if (!$personaId) return null;

        return Credencial::where('persona_id', $personaId)
            ->latest('fecha_emision')
            ->first();
    }

    public function listarPorEntidad(string $entidadType, int $entidadId): Collection
    {
        $personaId = $this->resolverPersonaId($entidadType, $entidadId);
        if (!$personaId) return collect();

        return Credencial::where('persona_id', $personaId)
            ->latest('fecha_emision')
            ->get();
    }

    public function buscarPorId(int $id): ?Credencial
    {
        return Credencial::with('persona')->find($id);
    }

    public function crear(array $datos): Credencial
    {
        if (isset($datos['estado'])) {
            $datos['estado'] = strtoupper($datos['estado']);
        }
        if (isset($datos['estado_credencial']) && !isset($datos['motivo_estado'])) {
            $datos['motivo_estado'] = $datos['estado_credencial'];
            unset($datos['estado_credencial']);
        }
        return Credencial::create($datos);
    }

    public function actualizar(int $id, array $datos): Credencial
    {
        $cred = Credencial::findOrFail($id);
        if (isset($datos['estado'])) {
            $datos['estado'] = strtoupper($datos['estado']);
        }
        if (isset($datos['estado_credencial']) && !isset($datos['motivo_estado'])) {
            $datos['motivo_estado'] = $datos['estado_credencial'];
            unset($datos['estado_credencial']);
        }
        $cred->update($datos);
        return $cred;
    }

    private function resolverPersonaId(string $entidadType, int $entidadId): ?int
    {
        if ($entidadType === SocioTitular::class || in_array(strtolower($entidadType), ['socio', 'titular'], true)) {
            return SocioTitular::where('id', $entidadId)->value('persona_id');
        }
        return BeneficiarioTitular::where('id', $entidadId)->value('persona_id');
    }
}
