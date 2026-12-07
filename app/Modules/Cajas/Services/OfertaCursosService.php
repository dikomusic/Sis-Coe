<?php

namespace App\Modules\Cajas\Services;

use App\Models\HorarioCurso;
use App\Models\Tarifa;
use App\Modules\Cajas\Contracts\HorarioCursoRepositoryInterface;
use App\Modules\Cajas\DTOs\HorarioVentanillaDTO;
use App\Modules\Cajas\DTOs\TarifaVentanillaDTO;

class OfertaCursosService
{
    public function __construct(
        protected HorarioCursoRepositoryInterface $horarioRepo
    ) {}

    public function obtenerOfertaVentanilla(): array
    {
        $disciplinas = $this->horarioRepo->obtenerDisciplinasActivas();
        $horariosModel = $this->horarioRepo->obtenerActivosOrdenados();
        $tarifasModel = $this->horarioRepo->obtenerTarifasActivas();
        $temporadaActiva = $this->horarioRepo->obtenerTemporadaActiva();

        $horarios = $horariosModel
            ->map(fn(HorarioCurso $h) => $this->construirHorarioDTO($h)->toArray())
            ->values()
            ->all();

        $horasDisponibles = collect($horarios)
            ->pluck('hora_inicio')
            ->unique()
            ->sort()
            ->values()
            ->all();

        $tarifas = $tarifasModel
            ->map(fn(Tarifa $t) => $this->construirTarifaDTO($t)->toArray())
            ->sortBy([
                ['cantidad_clases', 'asc'],
                ['costo', 'asc'],
            ])
            ->values()
            ->all();

        return [
            'disciplinas' => $disciplinas,
            'horarios' => $horarios,
            'horasDisponibles' => $horasDisponibles,
            'tarifas' => $tarifas,
            'temporadaActiva' => $temporadaActiva,
        ];
    }

    public function obtenerHorariosPorDisciplina(int $disciplinaId): array
    {
        return $this->horarioRepo
            ->obtenerPorDisciplina($disciplinaId)
            ->map(fn(HorarioCurso $h) => $this->construirHorarioDTO($h)->toArray())
            ->values()
            ->all();
    }

    public function construirHorarioDTO(HorarioCurso $h): HorarioVentanillaDTO
    {
        $horaInicio = substr((string) $h->hora_inicio, 0, 5);
        $horaFin = substr((string) $h->hora_fin, 0, 5);
        [$hh, $mm] = array_pad(explode(':', $horaInicio), 2, '0');
        $horaMinutos = ((int) $hh * 60) + (int) $mm;

        $diasNums = $h->relationLoaded('diasSemanaRel')
            ? $h->diasSemanaRel->pluck('dia_semana')->map(fn($d) => (int) $d)->values()->all()
            : [];

        $dias = strtoupper((string) ($h->dias_resumen ?? ''));
        $esAccesoLibre = ($dias === 'HORARIO LIBRE');
        $esFinDeSemana = $esAccesoLibre
            ? false
            : (!empty($diasNums)
                ? collect($diasNums)->every(fn($d) => in_array($d, [6, 7], true))
                : (str_contains($dias, 'SAB') || str_contains($dias, 'DOM')));

        $cupoMax = (int) $h->capacidad_maxima;
        $cupoActual = (int) ($h->inscripciones_activas_count ?? $h->cupo_actual);
        $disponibles = max(0, $cupoMax - $cupoActual);

        return new HorarioVentanillaDTO(
            id: $h->id,
            disciplinaId: (int) $h->disciplina_id,
            disciplinaNombre: $h->disciplina?->nombre ?? 'CURSO',
            ambiente: $h->ambiente?->nombre,
            nivel: $h->nivel?->nombre,
            dias: $dias,
            diasSemanaNums: $diasNums,
            esFinDeSemana: $esFinDeSemana,
            horaInicio: $horaInicio,
            horaFin: $horaFin,
            rangoHorario: "{$horaInicio} - {$horaFin}",
            horaMinutos: $horaMinutos,
            instructor: $h->nombre_instructores,
            cupoMaximo: $cupoMax,
            cupoActual: $cupoActual,
            cuposDisponibles: $disponibles,
            temporada: $h->temporada ?? 'REGULAR',
        );
    }

    public function construirTarifaDTO(Tarifa $t): TarifaVentanillaDTO
    {
        $modNombre = strtoupper((string) ($t->modalidad?->nombre ?? 'REGULAR'));

        return new TarifaVentanillaDTO(
            id: $t->id,
            nombre: $t->nombre,
            modalidadNombre: $modNombre,
            cantidadClases: (int) ($t->modalidad?->cantidad_clases ?? 12),
            esSabado: (bool) ($t->modalidad?->es_fin_de_semana ?? str_contains($modNombre, 'SAB')),
            costo: (float) $t->costo,
            modalidadId: (int) $t->modalidad_id,
            disciplinaId: $t->modalidad?->disciplina_id ? (int) $t->modalidad->disciplina_id : null,
            tipoPersona: strtoupper((string) ($t->tipo_persona ?? 'PARTICULAR')),
        );
    }
}
