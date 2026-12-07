<?php

namespace App\Modules\Socios\Repositories;

use App\Shared\Repositories\BaseEloquentRepository;
use App\Modules\Socios\Contracts\SocioRepositoryInterface;
use App\Models\ArmaEspecialidad;
use App\Models\Destino;
use App\Models\Grado;
use App\Models\Persona;
use App\Models\SocioTitular;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class EloquentSocioRepository extends BaseEloquentRepository implements SocioRepositoryInterface
{
    protected function getModel(): Model
    {
        return new SocioTitular();
    }

    public function listarConFiltros(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        $query = SocioTitular::with(['persona', 'gradoRel', 'armaRel', 'destinoRel']);

        if (!empty($filtros['buscar'])) {
            $texto = trim($filtros['buscar']);
            $query->where(function ($q) use ($texto) {
                $q->where('boleta_pago', 'ilike', "%{$texto}%")
                  ->orWhere('codigo_cossmil', 'ilike', "%{$texto}%")
                  ->orWhereHas('persona', function ($pq) use ($texto) {
                      $pq->where('ci', 'ilike', "%{$texto}%")
                         ->orWhereRaw("CONCAT_WS(' ', nombres, paterno, materno) ILIKE ?", ["%{$texto}%"])
                         ->orWhereRaw("CONCAT_WS(' ', paterno, materno, nombres) ILIKE ?", ["%{$texto}%"]);
                  });
            });
        }

        if (!empty($filtros['grado'])) {
            $gradoFiltro = trim($filtros['grado']);
            $query->whereHas('gradoRel', fn($gq) => $gq->where('nombre', 'ilike', "%{$gradoFiltro}%")->orWhere('abreviatura', 'ilike', "%{$gradoFiltro}%"));
        }
        if (!empty($filtros['situacion'])) {
            $query->where('situacion_actual', $filtros['situacion']);
        }
        if (!empty($filtros['estado'])) {
            $query->where('estado_socio', strtoupper($filtros['estado']));
        }

        return $query->latest('id')->paginate($porPagina);
    }

    public function buscarPorId(int $id): ?SocioTitular
    {
        return SocioTitular::with(['persona', 'gradoRel', 'armaRel', 'destinoRel', 'beneficiarios.persona', 'credenciales', 'documentos'])->find($id);
    }

    public function crear(array $datos): SocioTitular
    {
        return DB::transaction(function () use ($datos) {
            $persona = Persona::create([
                'ci' => $datos['ci'] ?? null,
                'nombres' => $datos['nombres'],
                'paterno' => $datos['paterno'] ?? null,
                'materno' => $datos['materno'] ?? null,
                'fecha_nacimiento' => $datos['fecha_nacimiento'] ?? null,
                'tipo_sangre' => $datos['tipo_sangre'] ?? null,
                'direccion' => $datos['direccion'] ?? null,
                'telf_cel' => $datos['telf_cel'] ?? null,
                'foto' => $datos['foto'] ?? null,
                'tipo_persona' => 'SOCIO',
            ]);

            $gradoId = $datos['grado_id'] ?? null;
            if (!$gradoId && !empty($datos['grado'])) {
                $grado = Grado::firstOrCreate(['nombre' => mb_strtoupper(trim($datos['grado']), 'UTF-8')]);
                $gradoId = $grado->id;
            }

            $armaId = $datos['arma_id'] ?? null;
            if (!$armaId && !empty($datos['arma_especialidad'])) {
                $arma = ArmaEspecialidad::firstOrCreate(['nombre' => mb_strtoupper(trim($datos['arma_especialidad']), 'UTF-8')]);
                $armaId = $arma->id;
            }

            $destinoId = $datos['destino_id'] ?? null;
            if (!$destinoId && !empty($datos['destino'])) {
                $dest = Destino::firstOrCreate(['nombre' => mb_strtoupper(trim($datos['destino']), 'UTF-8')]);
                $destinoId = $dest->id;
            }

            return SocioTitular::create([
                'persona_id' => $persona->id,
                'boleta_pago' => $datos['boleta_pago'] ?? ('BOL-' . $persona->id),
                'codigo_cossmil' => $datos['codigo_cossmil'] ?? ('COS-' . $persona->id),
                'grado_id' => $gradoId,
                'arma_id' => $armaId,
                'destino_id' => $destinoId,
                'situacion_actual' => $datos['situacion_actual'] ?? 'SERVICIO ACTIVO',
                'fecha_alta_ejercito' => $datos['fecha_alta_ejercito'] ?? null,
                'fecha_alta_coe' => $datos['fecha_alta_coe'] ?? now()->toDateString(),
                'estado_socio' => strtoupper($datos['estado_socio'] ?? 'ACTIVO'),
            ])->load(['persona', 'gradoRel', 'armaRel', 'destinoRel']);
        });
    }

    public function actualizar(int $id, array $datos): SocioTitular
    {
        return DB::transaction(function () use ($id, $datos) {
            $socio = SocioTitular::with('persona')->findOrFail($id);

            if ($socio->persona) {
                $camposPersona = array_intersect_key($datos, array_flip([
                    'ci', 'nombres', 'paterno', 'materno', 'fecha_nacimiento',
                    'tipo_sangre', 'direccion', 'telf_cel', 'foto'
                ]));
                if (!empty($camposPersona)) {
                    $socio->persona->update($camposPersona);
                }
            }

            $updateSocio = array_intersect_key($datos, array_flip([
                'boleta_pago', 'codigo_cossmil', 'grado_id', 'arma_id', 'destino_id',
                'situacion_actual', 'fecha_alta_ejercito', 'fecha_alta_coe', 'estado_socio'
            ]));

            if (empty($updateSocio['grado_id']) && !empty($datos['grado'])) {
                $updateSocio['grado_id'] = Grado::firstOrCreate(['nombre' => mb_strtoupper(trim($datos['grado']), 'UTF-8')])->id;
            }
            if (empty($updateSocio['arma_id']) && !empty($datos['arma_especialidad'])) {
                $updateSocio['arma_id'] = ArmaEspecialidad::firstOrCreate(['nombre' => mb_strtoupper(trim($datos['arma_especialidad']), 'UTF-8')])->id;
            }
            if (empty($updateSocio['destino_id']) && !empty($datos['destino'])) {
                $updateSocio['destino_id'] = Destino::firstOrCreate(['nombre' => mb_strtoupper(trim($datos['destino']), 'UTF-8')])->id;
            }
            if (!empty($updateSocio['estado_socio'])) {
                $updateSocio['estado_socio'] = strtoupper($updateSocio['estado_socio']);
            }

            if (!empty($updateSocio)) {
                $socio->update($updateSocio);
            }

            return $socio->fresh(['persona', 'gradoRel', 'armaRel', 'destinoRel']);
        });
    }

    public function eliminar(int $id): bool
    {
        $socio = SocioTitular::findOrFail($id);
        return (bool) $socio->delete();
    }
}
