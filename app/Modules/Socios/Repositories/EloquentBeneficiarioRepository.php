<?php

namespace App\Modules\Socios\Repositories;

use App\Shared\Repositories\BaseEloquentRepository;
use App\Modules\Socios\Contracts\BeneficiarioRepositoryInterface;
use App\Models\BeneficiarioTitular;
use App\Models\Parentesco;
use App\Models\Persona;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EloquentBeneficiarioRepository extends BaseEloquentRepository implements BeneficiarioRepositoryInterface
{
    protected function getModel(): Model
    {
        return new BeneficiarioTitular();
    }

    public function listarPorTitular(int $titularId): Collection
    {
        return BeneficiarioTitular::with(['persona', 'parentescoRel'])
            ->where('socio_titular_id', $titularId)
            ->get();
    }

    public function listarTodosPaginados(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        $query = BeneficiarioTitular::with(['persona', 'parentescoRel', 'socioTitular.persona']);

        if (!empty($filtros['buscar'])) {
            $texto = trim($filtros['buscar']);
            $query->whereHas('persona', function ($q) use ($texto) {
                $q->where('ci', 'ilike', "%{$texto}%")
                  ->orWhereRaw("CONCAT_WS(' ', nombres, paterno, materno) ILIKE ?", ["%{$texto}%"]);
            });
        }

        return $query->latest('id')->paginate($porPagina);
    }

    public function buscarPorId(int $id): ?BeneficiarioTitular
    {
        return BeneficiarioTitular::with(['persona', 'parentescoRel', 'socioTitular.persona', 'credenciales', 'documentos'])->find($id);
    }

    public function crear(array $datos): BeneficiarioTitular
    {
        return DB::transaction(function () use ($datos) {
            $persona = Persona::create([
                'ci' => $datos['ci'] ?? null,
                'nombres' => $datos['nombres'],
                'paterno' => $datos['paterno'] ?? null,
                'materno' => $datos['materno'] ?? null,
                'fecha_nacimiento' => $datos['fecha_nacimiento'] ?? null,
                'tipo_sangre' => $datos['tipo_sangre'] ?? null,
                'telf_cel' => $datos['telf_cel'] ?? null,
                'foto' => $datos['foto'] ?? null,
                'tipo_persona' => 'BENEFICIARIO',
            ]);

            $parentescoId = $datos['parentesco_id'] ?? null;
            if (!$parentescoId && !empty($datos['parentesco'])) {
                $nomPar = mb_strtoupper(trim($datos['parentesco']), 'UTF-8');
                $parentesco = Parentesco::firstOrCreate(
                    ['nombre' => $nomPar],
                    ['aplica_limite_edad' => in_array($nomPar, ['HIJO', 'HIJA', 'HIJASTRO', 'HIJASTRA'], true)]
                );
                $parentescoId = $parentesco->id;
            }

            $beneficiario = BeneficiarioTitular::create([
                'socio_titular_id' => (int) ($datos['socio_titular_id'] ?? $datos['id_titular']),
                'persona_id' => $persona->id,
                'parentesco_id' => $parentescoId,
                'codigo_cossmil' => $datos['codigo_cossmil'] ?? null,
                'fecha_alta_coe' => $datos['fecha_alta_coe'] ?? now()->toDateString(),
                'estado_beneficiario' => strtoupper($datos['estado_beneficiario'] ?? 'ACTIVO'),
                'estado_por_titular' => strtoupper($datos['estado_por_titular'] ?? 'ACTIVO'),
                'observacion' => $datos['observacion'] ?? $datos['nota'] ?? null,
            ])->load(['persona', 'parentescoRel']);

            $beneficiario->verificarBajaPorEdad();

            return $beneficiario;
        });
    }

    public function actualizar(int $id, array $datos): BeneficiarioTitular
    {
        return DB::transaction(function () use ($id, $datos) {
            $beneficiario = BeneficiarioTitular::with(['persona', 'parentescoRel'])->findOrFail($id);

            if ($beneficiario->persona) {
                $camposPersona = array_intersect_key($datos, array_flip([
                    'ci', 'nombres', 'paterno', 'materno', 'fecha_nacimiento',
                    'tipo_sangre', 'telf_cel', 'foto'
                ]));
                if (!empty($camposPersona)) {
                    $beneficiario->persona->update($camposPersona);
                }
            }

            $updateBen = array_intersect_key($datos, array_flip([
                'socio_titular_id', 'parentesco_id', 'codigo_cossmil',
                'fecha_alta_coe', 'estado_beneficiario', 'estado_por_titular', 'observacion'
            ]));

            if (empty($updateBen['parentesco_id']) && !empty($datos['parentesco'])) {
                $nomPar = mb_strtoupper(trim($datos['parentesco']), 'UTF-8');
                $updateBen['parentesco_id'] = Parentesco::firstOrCreate(
                    ['nombre' => $nomPar],
                    ['aplica_limite_edad' => in_array($nomPar, ['HIJO', 'HIJA', 'HIJASTRO', 'HIJASTRA'], true)]
                )->id;
            }
            if (!empty($updateBen['estado_beneficiario'])) {
                $updateBen['estado_beneficiario'] = strtoupper($updateBen['estado_beneficiario']);
            }
            if (!empty($updateBen['estado_por_titular'])) {
                $updateBen['estado_por_titular'] = strtoupper($updateBen['estado_por_titular']);
            }

            if (!empty($updateBen)) {
                $beneficiario->update($updateBen);
            }

            $beneficiario->refresh()->load(['persona', 'parentescoRel']);
            $beneficiario->verificarBajaPorEdad();

            return $beneficiario;
        });
    }

    public function eliminar(int $id): bool
    {
        $beneficiario = BeneficiarioTitular::findOrFail($id);
        return (bool) $beneficiario->delete();
    }
}
