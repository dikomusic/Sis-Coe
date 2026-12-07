<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $apoyos = DB::table('horario_instructores')
                ->where('rol', 'APOYO')
                ->get();

            foreach ($apoyos as $apoyo) {
                $horarioOriginal = DB::table('horarios_cursos')
                    ->where('id', $apoyo->horario_curso_id)
                    ->first();

                if (!$horarioOriginal) {
                    continue;
                }

                // Verificar si ya existe un turno independiente para este instructor en el mismo horario/temporada
                $yaExiste = DB::table('horarios_cursos as hc')
                    ->join('horario_instructores as hi', 'hi.horario_curso_id', '=', 'hc.id')
                    ->where('hc.disciplina_id', $horarioOriginal->disciplina_id)
                    ->where('hc.temporada', $horarioOriginal->temporada)
                    ->where('hc.dias_resumen', $horarioOriginal->dias_resumen)
                    ->where('hc.hora_inicio', $horarioOriginal->hora_inicio)
                    ->where('hc.hora_fin', $horarioOriginal->hora_fin)
                    ->where('hi.instructor_id', $apoyo->instructor_id)
                    ->where('hi.rol', 'TITULAR')
                    ->exists();

                if (!$yaExiste) {
                    $nuevoHorarioId = DB::table('horarios_cursos')->insertGetId([
                        'disciplina_id'    => $horarioOriginal->disciplina_id,
                        'ambiente_id'      => $horarioOriginal->ambiente_id,
                        'nivel_id'         => $horarioOriginal->nivel_id,
                        'dias_resumen'     => $horarioOriginal->dias_resumen,
                        'hora_inicio'      => $horarioOriginal->hora_inicio,
                        'hora_fin'         => $horarioOriginal->hora_fin,
                        'capacidad_maxima' => $horarioOriginal->capacidad_maxima,
                        'temporada'        => $horarioOriginal->temporada,
                        'activo'           => $horarioOriginal->activo,
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);

                    // Copiar sus días normalizados en horario_dias
                    $dias = DB::table('horario_dias')
                        ->where('horario_curso_id', $horarioOriginal->id)
                        ->pluck('dia_semana');

                    foreach ($dias as $diaSemana) {
                        DB::table('horario_dias')->insert([
                            'horario_curso_id' => $nuevoHorarioId,
                            'dia_semana'       => $diaSemana,
                        ]);
                    }

                    // Asignar al instructor como TITULAR de su propio turno
                    DB::table('horario_instructores')->insert([
                        'horario_curso_id' => $nuevoHorarioId,
                        'instructor_id'    => $apoyo->instructor_id,
                        'rol'              => 'TITULAR',
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);
                }

                // Quitar la asignación APOYO del turno original para que quede 1 docente por clase
                DB::table('horario_instructores')
                    ->where('id', $apoyo->id)
                    ->delete();
            }
        });
    }

    public function down(): void
    {
        // Reversible manualmente si se requiere volver a co-docencia
    }
};
