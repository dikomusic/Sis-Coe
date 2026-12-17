<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            // 1. Limpiar físicamente CI sintéticos (INST-xxx) en personas
            DB::table('personas')
                ->whereNotNull('ci')
                ->whereRaw("UPPER(TRIM(ci)) LIKE 'INST-%'")
                ->update(['ci' => null]);

            // 2. Detectar y fusionar instructores duplicados por nombre completo normalizado
            $instructores = DB::table('instructores as i')
                ->join('personas as p', 'p.id', '=', 'i.persona_id')
                ->select(
                    'i.id as instructor_id',
                    'i.persona_id',
                    'i.estado',
                    'p.nombres',
                    'p.paterno',
                    'p.materno',
                    'p.ci',
                    'p.telf_cel'
                )
                ->get();

            $horariosCount = DB::table('horario_instructores')
                ->select('instructor_id', DB::raw('COUNT(*) as total'))
                ->groupBy('instructor_id')
                ->pluck('total', 'instructor_id');

            $grupos = [];
            foreach ($instructores as $inst) {
                $nombreNorm = preg_replace(
                    '/\s+/',
                    ' ',
                    mb_strtoupper(trim(($inst->nombres ?? '') . ' ' . ($inst->paterno ?? '') . ' ' . ($inst->materno ?? '')), 'UTF-8')
                );
                if ($nombreNorm === '') {
                    continue;
                }
                $inst->horarios_total = (int) ($horariosCount[$inst->instructor_id] ?? 0);
                $grupos[$nombreNorm][] = $inst;
            }

            foreach ($grupos as $grupo) {
                if (count($grupo) < 2) {
                    continue;
                }

                // Elegir titular principal: primero ACTIVO, luego más horarios, luego menor ID
                usort($grupo, function ($a, $b) {
                    $actA = strtoupper((string) $a->estado) === 'ACTIVO' ? 0 : 1;
                    $actB = strtoupper((string) $b->estado) === 'ACTIVO' ? 0 : 1;
                    if ($actA !== $actB) {
                        return $actA <=> $actB;
                    }
                    if ($a->horarios_total !== $b->horarios_total) {
                        return $b->horarios_total <=> $a->horarios_total;
                    }
                    return $a->instructor_id <=> $b->instructor_id;
                });

                $principal = array_shift($grupo);

                foreach ($grupo as $dup) {
                    // Copiar teléfono o CI real si el principal no los tenía
                    $updatesPersona = [];
                    if (empty($principal->ci) && !empty($dup->ci)) {
                        $updatesPersona['ci'] = $dup->ci;
                        $principal->ci = $dup->ci;
                    }
                    if (empty($principal->telf_cel) && !empty($dup->telf_cel)) {
                        $updatesPersona['telf_cel'] = $dup->telf_cel;
                        $principal->telf_cel = $dup->telf_cel;
                    }
                    if (!empty($updatesPersona)) {
                        DB::table('personas')->where('id', $principal->persona_id)->update($updatesPersona);
                    }

                    // Reasignar horarios en tabla pivote horario_instructores sin duplicar pares
                    $asignacionesDup = DB::table('horario_instructores')
                        ->where('instructor_id', $dup->instructor_id)
                        ->get();

                    foreach ($asignacionesDup as $asig) {
                        $yaExiste = DB::table('horario_instructores')
                            ->where('horario_curso_id', $asig->horario_curso_id)
                            ->where('instructor_id', $principal->instructor_id)
                            ->exists();

                        if ($yaExiste) {
                            DB::table('horario_instructores')
                                ->where('horario_curso_id', $asig->horario_curso_id)
                                ->where('instructor_id', $dup->instructor_id)
                                ->delete();
                        } else {
                            DB::table('horario_instructores')
                                ->where('horario_curso_id', $asig->horario_curso_id)
                                ->where('instructor_id', $dup->instructor_id)
                                ->update(['instructor_id' => $principal->instructor_id]);
                        }
                    }

                    // Eliminar el instructor duplicado
                    DB::table('instructores')->where('id', $dup->instructor_id)->delete();

                    // Eliminar la persona huérfana solo si no tiene relaciones en el resto del sistema
                    if ((int) $dup->persona_id !== (int) $principal->persona_id) {
                        $tieneReferencias = DB::table('inscripciones')->where('persona_id', $dup->persona_id)->exists()
                            || DB::table('socios_titulares')->where('persona_id', $dup->persona_id)->exists()
                            || DB::table('beneficiarios_titulares')->where('persona_id', $dup->persona_id)->exists()
                            || DB::table('particulares')->where('persona_id', $dup->persona_id)->exists()
                            || DB::table('instructores')->where('persona_id', $dup->persona_id)->exists();

                        if (!$tieneReferencias) {
                            DB::table('personas')->where('id', $dup->persona_id)->delete();
                        }
                    }
                }
            }

            // 3. Coherencia: asegurar ACTIVO a todo instructor que tenga turnos activos actualmente
            $instructoresConTurnosActivos = DB::table('horario_instructores as hi')
                ->join('horarios_cursos as hc', 'hc.id', '=', 'hi.horario_curso_id')
                ->where('hc.activo', true)
                ->distinct()
                ->pluck('hi.instructor_id');

            if ($instructoresConTurnosActivos->isNotEmpty()) {
                DB::table('instructores')
                    ->whereIn('id', $instructoresConTurnosActivos)
                    ->where('estado', '!=', 'ACTIVO')
                    ->update(['estado' => 'ACTIVO']);
            }
        });
    }

    public function down(): void
    {
        // Migración de saneamiento de datos duplicados (irreversible de forma segura)
    }
};
