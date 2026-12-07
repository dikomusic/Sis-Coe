<?php

namespace App\Modules\Cajas\Repositories;

use App\Shared\Repositories\BaseEloquentRepository;
use App\Models\Disciplina;
use App\Models\HorarioCurso;
use App\Models\Tarifa;
use App\Modules\Cajas\Contracts\HorarioCursoRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class EloquentHorarioCursoRepository extends BaseEloquentRepository implements HorarioCursoRepositoryInterface
{
    protected function getModel(): Model
    {
        return new HorarioCurso();
    }

    public function getActivosConRelaciones(): Collection
    {
        return HorarioCurso::with(['disciplina', 'ambiente', 'nivel', 'instructores.persona', 'diasSemanaRel'])
            ->where('activo', true)
            ->get();
    }

    public function getDisciplinasConModalidadesYHorarios(): Collection
    {
        return Disciplina::where('activo', true)
            ->with([
                'modalidades' => fn($q) => $q->where('activo', true)->with('tarifas'),
                'horarios' => fn($q) => $q->where('activo', true)->with(['instructores.persona', 'ambiente', 'nivel'])
            ])
            ->get();
    }

    public function findById(int $id): ?HorarioCurso
    {
        return HorarioCurso::with(['disciplina', 'ambiente', 'nivel', 'instructores.persona', 'diasSemanaRel'])->find($id);
    }

    public function obtenerPorDisciplina(int $disciplinaId): Collection
    {
        return HorarioCurso::where('disciplina_id', $disciplinaId)
            ->where('activo', true)
            ->with(['disciplina', 'ambiente', 'nivel', 'instructores.persona', 'diasSemanaRel'])
            ->withCount('inscripcionesActivas')
            ->orderBy('hora_inicio')
            ->orderBy('dias_resumen')
            ->get();
    }

    public function obtenerActivosOrdenados(): Collection
    {
        return HorarioCurso::where('activo', true)
            ->with(['disciplina', 'ambiente', 'nivel', 'instructores.persona', 'diasSemanaRel'])
            ->withCount('inscripcionesActivas')
            ->orderBy('hora_inicio')
            ->orderBy('disciplina_id')
            ->orderBy('dias_resumen')
            ->get();
    }

    public function obtenerTemporadaActiva(): string
    {
        return (string) (HorarioCurso::where('activo', true)->value('temporada') ?? 'REGULAR');
    }

    public function obtenerDisciplinasActivas(): Collection
    {
        return Disciplina::where('activo', true)
            ->orderByRaw("CASE WHEN nombre = 'NATACION' THEN 1 WHEN nombre = 'NATACION NIÑOS' THEN 2 ELSE 3 END")
            ->orderBy('nombre')
            ->get();
    }

    public function obtenerTarifasActivas(): Collection
    {
        return Tarifa::where('activo', true)
            ->with('modalidad')
            ->orderBy('precio')
            ->get();
    }
}
