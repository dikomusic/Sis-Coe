<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InstructoresHorariosSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // 1. Marcar todos los horarios existentes como LEGACY e inactivos (sin romper FKs)
            DB::table('horarios_cursos')->update([
                'activo' => false,
                'temporada' => 'LEGACY',
            ]);

            // Eliminar horarios huérfanos sin inscripciones para mantener la tabla limpia
            $horariosUsados = DB::table('inscripciones')
                ->whereNotNull('horario_curso_id')
                ->distinct()
                ->pluck('horario_curso_id')
                ->toArray();

            if (!empty($horariosUsados)) {
                DB::table('horarios_cursos')->whereNotIn('id', $horariosUsados)->delete();
            } else {
                DB::table('horarios_cursos')->delete();
            }

            DB::table('instructores')->update(['estado' => 'INACTIVO']);

            // 2. Disciplinas oficiales activas
            $disciplinasOficiales = [
                'NATACION' => 'Piscina Grande - Adultos y General',
                'NATACION NIÑOS' => 'Piscina Pequeña - Infantil',
                'BAILE FITNESS' => 'Salón de Aeróbicos',
                'BASQUETBALL' => 'Cancha Polifuncional',
                'BALLET' => 'Salón de Aeróbicos - Infantil',
                'VOLEIBOL' => 'Cancha Polifuncional',
                'FUTSAL' => 'Cancha Polifuncional',
                'TAEKWONDO' => 'Salón de Aeróbicos',
                'YOGA' => 'Salón Jardín Parrillero',
                'AJEDREZ' => 'Comedor Hotel',
                'PREPARACION COLMIL' => 'Preparación Física y Natación COLMIL',
            ];

            $disciplinaIds = [];
            foreach ($disciplinasOficiales as $nombre => $desc) {
                $disc = DB::table('disciplinas')->where('nombre', $nombre)->first();
                if ($disc) {
                    DB::table('disciplinas')->where('id', $disc->id)->update([
                        'descripcion' => $desc,
                        'activo' => true,
                        'updated_at' => now(),
                    ]);
                    $disciplinaIds[$nombre] = $disc->id;
                } else {
                    $disciplinaIds[$nombre] = DB::table('disciplinas')->insertGetId([
                        'nombre' => $nombre,
                        'descripcion' => $desc,
                        'activo' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
            DB::table('disciplinas')->whereNotIn('nombre', array_keys($disciplinasOficiales))->update(['activo' => false]);

            // 2.1 Asegurar que PREPARACION COLMIL, BALLET, YOGA y AJEDREZ tengan tarifas para SOCIO / BENEFICIARIO / PARTICULAR
            $colmilId = $disciplinaIds['PREPARACION COLMIL'];
            $colmilMod = DB::table('modalidades')->where('disciplina_id', $colmilId)->first();
            if (!$colmilMod) {
                $colmilModId = DB::table('modalidades')->insertGetId([
                    'disciplina_id' => $colmilId,
                    'nombre' => 'MENSUAL COLMIL',
                    'cantidad_clases' => 12,
                    'frecuencia_semanal' => 3,
                    'activo' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                foreach ([['SOCIO', 80], ['BENEFICIARIO', 80], ['PARTICULAR', 200]] as [$tipo, $precio]) {
                    DB::table('tarifas')->insert([
                        'modalidad_id' => $colmilModId,
                        'tipo_persona' => $tipo,
                        'precio' => $precio,
                        'activo' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            foreach (['BALLET', 'YOGA', 'AJEDREZ'] as $discNombre) {
                $dId = $disciplinaIds[$discNombre];
                $mod = DB::table('modalidades')->where('disciplina_id', $dId)->first();
                if ($mod) {
                    foreach (['SOCIO', 'BENEFICIARIO'] as $tipo) {
                        $existe = DB::table('tarifas')
                            ->join('modalidades', 'tarifas.modalidad_id', '=', 'modalidades.id')
                            ->where('modalidades.disciplina_id', $dId)
                            ->where('tarifas.tipo_persona', $tipo)
                            ->where('tarifas.activo', true)
                            ->exists();
                        if (!$existe) {
                            DB::table('tarifas')->insert([
                                'modalidad_id' => $mod->id,
                                'tipo_persona' => $tipo,
                                'precio' => 80.00,
                                'activo' => true,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }

            // 3. Profesores oficiales (con clave única para evitar colisiones como Maria Pabon vs Pamela Pabon)
            $profesores = [
                'PEREZ' => ['nombres' => 'ROSALIA', 'paterno' => 'PEREZ', 'materno' => 'RODRIGUEZ', 'especialidad' => 'NATACION'],
                'LANZA' => ['nombres' => 'EDUARDO', 'paterno' => 'LANZA', 'materno' => null, 'especialidad' => 'NATACION NIÑOS'],
                'MUÑOZ' => ['nombres' => 'MICAELA', 'paterno' => 'MUÑOZ', 'materno' => 'VARGAS', 'especialidad' => 'NATACION'],
                'MARIA_PABON' => ['nombres' => 'MARIA', 'paterno' => 'PABON', 'materno' => 'GARCIA', 'especialidad' => 'NATACION'],
                'PAMELA_PABON' => ['nombres' => 'PAMELA', 'paterno' => 'PABON', 'materno' => null, 'especialidad' => 'NATACION'],
                'LEON' => ['nombres' => 'ROBERTO', 'paterno' => 'LEON', 'materno' => 'PEÑA', 'especialidad' => 'NATACION'],
                'RIOS' => ['nombres' => 'FELIPE', 'paterno' => 'RIOS', 'materno' => null, 'especialidad' => 'NATACION'],
                'FERRUFINO' => ['nombres' => 'VERONICA', 'paterno' => 'FERRUFINO', 'materno' => 'ARDUZ', 'especialidad' => 'NATACION'],
                'PLATA' => ['nombres' => 'MIGUEL ALEJANDRO', 'paterno' => 'PLATA', 'materno' => 'CHOQUE', 'especialidad' => 'TAEKWONDO'],
                'GUTIERREZ' => ['nombres' => 'EDGAR', 'paterno' => 'GUTIERREZ', 'materno' => null, 'especialidad' => 'BAILE FITNESS'],
                'MORALES' => ['nombres' => 'CLAUDIA K.', 'paterno' => 'MORALES', 'materno' => 'VEGA', 'especialidad' => 'BAILE FITNESS'],
                'AMONZABEL' => ['nombres' => 'CLAUDIA', 'paterno' => 'AMONZABEL', 'materno' => 'MENESES', 'especialidad' => 'YOGA'],
                'RODRIGUEZ' => ['nombres' => 'ANDREA', 'paterno' => 'RODRIGUEZ', 'materno' => 'ORTUBE', 'especialidad' => 'BASQUETBALL'],
                'MONRROY' => ['nombres' => 'MAX', 'paterno' => 'MONRROY', 'materno' => 'GARCIA', 'especialidad' => 'FUTSAL'],
                'DE_LA_FUENTE' => ['nombres' => 'EMILIO', 'paterno' => 'DE LA FUENTE', 'materno' => 'RUBIN DE CELIS', 'especialidad' => 'VOLEIBOL'],
                'CHINO' => ['nombres' => 'MARGARITA T.', 'paterno' => 'CHINO', 'materno' => 'TSVETKOVA', 'especialidad' => 'AJEDREZ'],
                'DAVALOS' => ['nombres' => 'CATHERINE', 'paterno' => 'DAVALOS', 'materno' => null, 'especialidad' => 'BALLET'],
                'RUEDA' => ['nombres' => 'ALVARO', 'paterno' => 'RUEDA', 'materno' => null, 'especialidad' => 'PREPARACION COLMIL'],
            ];

            $instructorIds = [];
            foreach ($profesores as $key => $p) {
                $primerNombre = explode(' ', $p['nombres'])[0];
                $persona = DB::table('personas')
                    ->where('tipo_persona', 'INSTRUCTOR')
                    ->where('paterno', 'ILIKE', '%' . $p['paterno'] . '%')
                    ->where('nombres', 'ILIKE', '%' . $primerNombre . '%')
                    ->first();

                if ($persona) {
                    DB::table('personas')->where('id', $persona->id)->update([
                        'nombres' => $p['nombres'],
                        'paterno' => $p['paterno'],
                        'materno' => $p['materno'],
                        'updated_at' => now(),
                    ]);
                    $personaId = $persona->id;
                } else {
                    $personaId = DB::table('personas')->insertGetId([
                        'nombres' => $p['nombres'],
                        'paterno' => $p['paterno'],
                        'materno' => $p['materno'],
                        'tipo_persona' => 'INSTRUCTOR',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                $inst = DB::table('instructores')->where('persona_id', $personaId)->first();
                if ($inst) {
                    DB::table('instructores')->where('id', $inst->id)->update([
                        'especialidad' => $p['especialidad'],
                        'estado' => 'ACTIVO',
                        'updated_at' => now(),
                    ]);
                    $instructorId = $inst->id;
                } else {
                    $instructorId = DB::table('instructores')->insertGetId([
                        'persona_id' => $personaId,
                        'especialidad' => $p['especialidad'],
                        'estado' => 'ACTIVO',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                $instructorIds[$key] = $instructorId;
            }

            // 3.1 Catálogos NDB de Ambientes y Niveles
            $ambientesMap = DB::table('ambientes')->pluck('id', 'nombre')->toArray();
            $nivelesMap = DB::table('niveles')->pluck('id', 'nombre')->toArray();

            $ambientePorDisciplina = [
                'NATACION'           => 'PISCINA GRANDE',
                'NATACION NIÑOS'     => 'PISCINA PEQUEÑA',
                'BAILE FITNESS'      => 'SALON DE AEROBICOS',
                'BALLET'             => 'SALON DE AEROBICOS',
                'TAEKWONDO'          => 'SALON DE AEROBICOS',
                'BASQUETBALL'        => 'CANCHA POLIFUNCIONAL',
                'VOLEIBOL'           => 'CANCHA POLIFUNCIONAL',
                'FUTSAL'             => 'CANCHA POLIFUNCIONAL',
                'YOGA'               => 'SALON JARDIN PARRILLERO',
                'AJEDREZ'            => 'COMEDOR HOTEL',
                'PREPARACION COLMIL' => 'PISCINA GRANDE',
            ];

            $parsearDias = static function (string $texto): array {
                $upper = mb_strtoupper($texto, 'UTF-8');
                if (str_contains($upper, 'LUNES A VIERNES')) return [1, 2, 3, 4, 5];
                if (str_contains($upper, 'MARTES A VIERNES')) return [2, 3, 4, 5];
                $dias = [];
                if (preg_match('/\bLUN/', $upper)) $dias[] = 1;
                if (preg_match('/\bMAR/', $upper)) $dias[] = 2;
                if (preg_match('/\bMI[EÉ]/', $upper)) $dias[] = 3;
                if (preg_match('/\bJUE/', $upper)) $dias[] = 4;
                if (preg_match('/\bVIE/', $upper)) $dias[] = 5;
                if (preg_match('/\bS[AÁ]B/', $upper)) $dias[] = 6;
                if (preg_match('/\bDOM/', $upper)) $dias[] = 7;
                return $dias;
            };

            $detectarNivel = static function (string $texto, string $disciplina) use ($nivelesMap): ?int {
                $upper = mb_strtoupper($texto, 'UTF-8');
                if ($disciplina === 'PREPARACION COLMIL') return $nivelesMap['COLMIL'] ?? null;
                if (str_contains($upper, 'INFANTIL') || $disciplina === 'NATACION NIÑOS') return $nivelesMap['INFANTIL'] ?? null;
                if (str_contains($upper, 'JUVENIL')) return $nivelesMap['JUVENIL'] ?? null;
                if (str_contains($upper, 'ENTRENAMIENTO')) return $nivelesMap['ENTRENAMIENTO'] ?? null;
                return $nivelesMap['GENERAL'] ?? null;
            };

            $insertarTurno = function (
                string $temporada,
                string $dias,
                string $disciplina,
                string $profKey,
                string $horaIni,
                string $horaFin,
                int $capacidad = 12,
                ?string $coProfKey = null,
                bool $activo = true
            ) use (&$instructorIds, &$disciplinaIds, $ambientesMap, $ambientePorDisciplina, $parsearDias, $detectarNivel) {
                $discId = $disciplinaIds[$disciplina] ?? null;
                $instId = $instructorIds[$profKey] ?? null;
                $coInstId = $coProfKey ? ($instructorIds[$coProfKey] ?? null) : null;
                if (!$discId || !$instId) return;

                $ambienteId = $ambientesMap[$ambientePorDisciplina[$disciplina] ?? ''] ?? null;
                $nivelId = $detectarNivel($dias, $disciplina);

                $horarioId = DB::table('horarios_cursos')->insertGetId([
                    'disciplina_id' => $discId,
                    'ambiente_id' => $ambienteId,
                    'nivel_id' => $nivelId,
                    'dias_resumen' => $dias,
                    'hora_inicio' => $horaIni,
                    'hora_fin' => $horaFin,
                    'capacidad_maxima' => $capacidad,
                    'temporada' => $temporada,
                    'activo' => $activo,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($parsearDias($dias) as $diaSemana) {
                    DB::table('horario_dias')->insert([
                        'horario_curso_id' => $horarioId,
                        'dia_semana' => $diaSemana,
                    ]);
                }

                DB::table('horario_instructores')->insert([
                    'horario_curso_id' => $horarioId,
                    'instructor_id' => $instId,
                    'rol' => 'TITULAR',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($coInstId && $coInstId !== $instId) {
                    DB::table('horario_instructores')->insert([
                        'horario_curso_id' => $horarioId,
                        'instructor_id' => $coInstId,
                        'rol' => 'APOYO',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            };

            // =========================================================================
            // 4. REGIMEN REGULAR (AGRUPADO POR CICLOS SEMANALES REALES - ACTIVO = TRUE)
            // =========================================================================

            // NATACION PISCINA GRANDE (clases separadas por profesor, cada uno con su grupo de 12 cupos)
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'MUÑOZ', '06:00:00', '07:00:00', 12);
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'MARIA_PABON', '07:00:00', '08:00:00', 12);
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'MARIA_PABON', '08:00:00', '09:00:00', 12);
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'MARIA_PABON', '09:00:00', '10:00:00', 12);
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'MARIA_PABON', '10:00:00', '11:00:00', 12);
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '10:00:00', '11:00:00', 12);
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '11:00:00', '12:00:00', 12);
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '12:00:00', '13:00:00', 12);
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '13:00:00', '14:00:00', 12);
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '14:00:00', '15:00:00', 12);
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'LEON', '15:00:00', '16:00:00', 12);
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'RIOS', '15:00:00', '16:00:00', 12);
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'LEON', '16:00:00', '17:00:00', 12);
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'RIOS', '16:00:00', '17:00:00', 12);
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'LEON', '17:00:00', '18:00:00', 12);
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'LEON', '18:00:00', '19:00:00', 12);
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'MUÑOZ', '19:00:00', '20:00:00', 12);
            $insertarTurno('REGULAR', 'SABADOS', 'NATACION', 'FERRUFINO', '10:00:00', '11:00:00', 12);
            $insertarTurno('REGULAR', 'SABADOS', 'NATACION', 'FERRUFINO', '11:00:00', '12:00:00', 12);

            // NATACION NIÑOS PISCINA PEQUEÑA (3 turnos tarde)
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION NIÑOS', 'LANZA', '15:00:00', '16:00:00', 12);
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION NIÑOS', 'LANZA', '16:00:00', '17:00:00', 12);
            $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION NIÑOS', 'LANZA', '17:00:00', '18:00:00', 12);

            // BAILE FITNESS
            $insertarTurno('REGULAR', 'LUNES A VIERNES', 'BAILE FITNESS', 'GUTIERREZ', '09:00:00', '10:00:00', 25);
            $insertarTurno('REGULAR', 'LUN, MIE Y VIE', 'BAILE FITNESS', 'MORALES', '10:30:00', '11:30:00', 25);

            // YOGA
            $insertarTurno('REGULAR', 'LUN, MIE Y VIE', 'YOGA', 'AMONZABEL', '09:30:00', '11:00:00', 20);

            // BALLET
            $insertarTurno('REGULAR', 'LUN, MIE Y VIE (INFANTIL)', 'BALLET', 'DAVALOS', '15:00:00', '16:00:00', 20);

            // BASQUETBALL
            $insertarTurno('REGULAR', 'LUN, MIE Y VIE (INFANTIL)', 'BASQUETBALL', 'RODRIGUEZ', '14:30:00', '15:30:00', 20);
            $insertarTurno('REGULAR', 'LUN, MIE Y VIE (JUVENIL)', 'BASQUETBALL', 'RODRIGUEZ', '15:30:00', '16:30:00', 20);
            $insertarTurno('REGULAR', 'LUN, MIE Y VIE (ENTRENAMIENTO)', 'BASQUETBALL', 'RODRIGUEZ', '18:30:00', '19:30:00', 20);

            // VOLEIBOL
            $insertarTurno('REGULAR', 'LUN, MIE Y VIE (INFANTIL)', 'VOLEIBOL', 'DE_LA_FUENTE', '16:30:00', '17:30:00', 20);
            $insertarTurno('REGULAR', 'LUN, MIE Y VIE (JUVENIL)', 'VOLEIBOL', 'DE_LA_FUENTE', '17:30:00', '18:30:00', 20);

            // FUTSAL
            $insertarTurno('REGULAR', 'MAR Y JUE (INFANTIL)', 'FUTSAL', 'MONRROY', '14:30:00', '16:00:00', 20);
            $insertarTurno('REGULAR', 'MAR Y JUE (JUVENIL)', 'FUTSAL', 'MONRROY', '16:00:00', '17:30:00', 20);
            $insertarTurno('REGULAR', 'SABADOS (INFANTIL)', 'FUTSAL', 'MONRROY', '09:00:00', '10:30:00', 20);
            $insertarTurno('REGULAR', 'SABADOS (JUVENIL)', 'FUTSAL', 'MONRROY', '10:30:00', '12:00:00', 20);

            // TAEKWONDO
            $insertarTurno('REGULAR', 'MAR Y JUE (INFANTIL)', 'TAEKWONDO', 'PLATA', '15:30:00', '16:30:00', 20);
            $insertarTurno('REGULAR', 'MAR Y JUE (JUVENIL)', 'TAEKWONDO', 'PLATA', '16:30:00', '17:30:00', 20);
            $insertarTurno('REGULAR', 'SABADOS (JUVENIL)', 'TAEKWONDO', 'PLATA', '08:30:00', '09:30:00', 20);
            $insertarTurno('REGULAR', 'SABADOS (INFANTIL)', 'TAEKWONDO', 'PLATA', '09:30:00', '10:30:00', 20);

            // AJEDREZ
            $insertarTurno('REGULAR', 'JUEVES', 'AJEDREZ', 'CHINO', '17:00:00', '18:30:00', 15);
            $insertarTurno('REGULAR', 'SABADOS', 'AJEDREZ', 'CHINO', '10:30:00', '12:00:00', 15);

            // PREPARACION COLMIL
            $insertarTurno('REGULAR', 'VIERNES', 'PREPARACION COLMIL', 'RUEDA', '11:00:00', '13:00:00', 30);
            $insertarTurno('REGULAR', 'SABADOS Y DOMINGOS', 'PREPARACION COLMIL', 'RUEDA', '09:30:00', '10:30:00', 30);

            // =========================================================================
            // 5. REGIMEN VACACIONES (ACTIVO = FALSE, SE ACTIVA EN 1 CLIC)
            // =========================================================================

            // NATACION PISCINA GRANDE (VACACIONES - clases separadas por profesor)
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'MUÑOZ', '06:00:00', '07:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'MARIA_PABON', '07:00:00', '08:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'MARIA_PABON', '08:00:00', '09:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'MARIA_PABON', '09:00:00', '10:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '09:00:00', '10:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'MARIA_PABON', '10:00:00', '11:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '10:00:00', '11:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'MARIA_PABON', '11:00:00', '12:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '11:00:00', '12:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '12:00:00', '13:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '13:00:00', '14:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '14:00:00', '15:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'LEON', '15:00:00', '16:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PAMELA_PABON', '15:00:00', '16:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'LEON', '16:00:00', '17:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PAMELA_PABON', '16:00:00', '17:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'LEON', '17:00:00', '18:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PAMELA_PABON', '17:00:00', '18:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'LEON', '18:00:00', '19:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PAMELA_PABON', '18:00:00', '19:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'MUÑOZ', '19:00:00', '20:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'SABADOS', 'NATACION', 'FERRUFINO', '10:00:00', '11:00:00', 12, null, false);
            $insertarTurno('VACACIONES', 'SABADOS', 'NATACION', 'FERRUFINO', '11:00:00', '12:00:00', 12, null, false);

            // NATACION NIÑOS (VACACIONES: Mañana + Tarde)
            foreach (['09:00:00', '10:00:00', '11:00:00', '12:00:00', '14:00:00', '15:00:00', '16:00:00', '17:00:00'] as $hIni) {
                $hFin = sprintf('%02d:00:00', ((int) substr($hIni, 0, 2)) + 1);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION NIÑOS', 'LANZA', $hIni, $hFin, 12, null, false);
            }

            // BAILE FITNESS (VACACIONES)
            $insertarTurno('VACACIONES', 'LUNES A VIERNES', 'BAILE FITNESS', 'GUTIERREZ', '09:00:00', '10:00:00', 25, null, false);
            $insertarTurno('VACACIONES', 'LUN, MIE Y VIE', 'BAILE FITNESS', 'MORALES', '10:30:00', '11:30:00', 25, null, false);

            // YOGA (VACACIONES)
            $insertarTurno('VACACIONES', 'LUN, MIE Y VIE', 'YOGA', 'AMONZABEL', '09:30:00', '11:00:00', 20, null, false);

            // BALLET (VACACIONES)
            $insertarTurno('VACACIONES', 'LUN, MIE Y VIE (INFANTIL)', 'BALLET', 'DAVALOS', '15:00:00', '16:00:00', 20, null, false);

            // VOLEIBOL (VACACIONES - MAÑANA)
            $insertarTurno('VACACIONES', 'LUN, MIE Y VIE (INFANTIL)', 'VOLEIBOL', 'DE_LA_FUENTE', '09:00:00', '10:30:00', 20, null, false);
            $insertarTurno('VACACIONES', 'LUN, MIE Y VIE (JUVENIL)', 'VOLEIBOL', 'DE_LA_FUENTE', '10:30:00', '12:00:00', 20, null, false);

            // BASQUETBALL (VACACIONES)
            $insertarTurno('VACACIONES', 'LUN, MIE Y VIE (INFANTIL)', 'BASQUETBALL', 'RODRIGUEZ', '15:00:00', '16:30:00', 20, null, false);
            $insertarTurno('VACACIONES', 'LUN, MIE Y VIE (JUVENIL)', 'BASQUETBALL', 'RODRIGUEZ', '16:30:00', '18:00:00', 20, null, false);
            $insertarTurno('VACACIONES', 'LUN, MIE Y VIE (ENTRENAMIENTO)', 'BASQUETBALL', 'RODRIGUEZ', '18:30:00', '19:30:00', 20, null, false);

            // FUTSAL (VACACIONES)
            $insertarTurno('VACACIONES', 'MAR Y JUE (INFANTIL)', 'FUTSAL', 'MONRROY', '14:30:00', '16:00:00', 20, null, false);
            $insertarTurno('VACACIONES', 'MAR Y JUE (JUVENIL)', 'FUTSAL', 'MONRROY', '16:00:00', '17:30:00', 20, null, false);
            $insertarTurno('VACACIONES', 'SABADOS (INFANTIL)', 'FUTSAL', 'MONRROY', '09:00:00', '10:30:00', 20, null, false);
            $insertarTurno('VACACIONES', 'SABADOS (JUVENIL)', 'FUTSAL', 'MONRROY', '10:30:00', '12:00:00', 20, null, false);

            // TAEKWONDO (VACACIONES)
            $insertarTurno('VACACIONES', 'MAR Y JUE (INFANTIL)', 'TAEKWONDO', 'PLATA', '15:30:00', '16:30:00', 20, null, false);
            $insertarTurno('VACACIONES', 'MAR Y JUE (JUVENIL)', 'TAEKWONDO', 'PLATA', '16:30:00', '17:30:00', 20, null, false);
            $insertarTurno('VACACIONES', 'SABADOS (JUVENIL)', 'TAEKWONDO', 'PLATA', '08:30:00', '09:30:00', 20, null, false);
            $insertarTurno('VACACIONES', 'SABADOS (INFANTIL)', 'TAEKWONDO', 'PLATA', '09:30:00', '10:30:00', 20, null, false);

            // AJEDREZ (VACACIONES)
            $insertarTurno('VACACIONES', 'JUEVES', 'AJEDREZ', 'CHINO', '17:00:00', '18:30:00', 15, null, false);
            $insertarTurno('VACACIONES', 'SABADOS', 'AJEDREZ', 'CHINO', '10:00:00', '11:30:00', 15, null, false);

            // PREPARACION COLMIL (VACACIONES)
            $insertarTurno('VACACIONES', 'VIERNES', 'PREPARACION COLMIL', 'RUEDA', '11:00:00', '13:00:00', 30, null, false);
            $insertarTurno('VACACIONES', 'SABADOS Y DOMINGOS', 'PREPARACION COLMIL', 'RUEDA', '09:30:00', '10:30:00', 30, null, false);
        });
    }
}
