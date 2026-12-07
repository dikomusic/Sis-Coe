<?php

namespace App\Modules\Cajas\DTOs;

readonly class HorarioVentanillaDTO
{
    public function __construct(
        public int $id,
        public int $disciplinaId,
        public string $disciplinaNombre,
        public ?string $ambiente,
        public ?string $nivel,
        public string $dias,
        public array $diasSemanaNums,
        public bool $esFinDeSemana,
        public string $horaInicio,
        public string $horaFin,
        public string $rangoHorario,
        public int $horaMinutos,
        public string $instructor,
        public int $cupoMaximo,
        public int $cupoActual,
        public int $cuposDisponibles,
        public string $temporada,
    ) {}

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'disciplina_id' => $this->disciplinaId,
            'disciplina_nombre' => $this->disciplinaNombre,
            'ambiente' => $this->ambiente,
            'nivel' => $this->nivel,
            'dias' => $this->dias,
            'dias_semana' => $this->diasSemanaNums,
            'es_fin_de_semana' => $this->esFinDeSemana,
            'hora_inicio' => $this->horaInicio,
            'hora_fin' => $this->horaFin,
            'rango_horario' => $this->rangoHorario,
            'hora_minutos' => $this->horaMinutos,
            'instructor' => $this->instructor,
            'cupo_maximo' => $this->cupoMaximo,
            'cupo_actual' => $this->cupoActual,
            'cupos_disponibles' => $this->cuposDisponibles,
            'temporada' => $this->temporada,
        ];
    }
}
