<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HorarioCurso extends Model
{
    protected $table = 'horarios_cursos';

    protected $fillable = [
        'disciplina_id',
        'ambiente_id',
        'nivel_id',
        'dias_resumen',
        'hora_inicio',
        'hora_fin',
        'capacidad_maxima',
        'activo',
        'temporada',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function disciplina()
    {
        return $this->belongsTo(Disciplina::class, 'disciplina_id');
    }

    public function ambiente()
    {
        return $this->belongsTo(Ambiente::class, 'ambiente_id');
    }

    public function nivel()
    {
        return $this->belongsTo(Nivel::class, 'nivel_id');
    }

    public function diasSemanaRel()
    {
        return $this->hasMany(HorarioDia::class, 'horario_curso_id')->orderBy('dia_semana');
    }

    public function horarioInstructores()
    {
        return $this->hasMany(HorarioInstructor::class, 'horario_curso_id')
            ->orderByRaw("CASE WHEN rol = 'TITULAR' THEN 1 ELSE 2 END");
    }

    public function instructores()
    {
        return $this->belongsToMany(Instructor::class, 'horario_instructores', 'horario_curso_id', 'instructor_id')
            ->withPivot('rol')
            ->orderByRaw("CASE WHEN horario_instructores.rol = 'TITULAR' THEN 1 ELSE 2 END");
    }

    public function inscripciones()
    {
        return $this->hasMany(Inscripcion::class, 'horario_curso_id');
    }

    public function inscripcionesActivas()
    {
        return $this->hasMany(Inscripcion::class, 'horario_curso_id')
            ->where('estado', 'ACTIVA')
            ->where('fecha_fin', '>=', now()->toDateString());
    }

    public function getInstructorAttribute(): ?Instructor
    {
        if ($this->relationLoaded('instructores')) {
            return $this->instructores->first();
        }
        return $this->instructores()->with('persona')->first();
    }

    public function getNombreInstructoresAttribute(): string
    {
        $lista = $this->relationLoaded('instructores')
            ? $this->instructores
            : $this->instructores()->with('persona')->get();

        if ($lista->isEmpty()) {
            return strtoupper((string) ($this->dias_resumen ?? '')) === 'HORARIO LIBRE'
                ? 'ACCESO LIBRE'
                : 'SIN ASIGNAR';
        }

        return $lista->map(fn($inst) => $inst->persona?->nombre_completo ?? ($inst->especialidad ?? 'INSTRUCTOR COE'))
            ->implode(' & ');
    }

    public function getDiasAttribute(): string
    {
        return (string) ($this->dias_resumen ?? '');
    }

    public function getDiasSemanaAttribute(): ?string
    {
        return $this->dias_resumen;
    }

    public function getInscritosCountAttribute(): int
    {
        return $this->inscripcionesActivas()->count();
    }

    public function getCupoActualAttribute(): int
    {
        return $this->inscritos_count;
    }

    public function getCupoMaximoAttribute(): int
    {
        return (int) $this->capacidad_maxima;
    }

    public function getCuposDisponiblesAttribute(): int
    {
        return max(0, $this->capacidad_maxima - $this->inscritos_count);
    }

    public function tieneCupo(): bool
    {
        return $this->inscritos_count < $this->capacidad_maxima;
    }
}
