<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class CajasCatalogoOficialSeeder extends Seeder
{
    /**
     * Seeder oficial e idempotente (post-NDB) para instalaciones nuevas y equipos de desarrollo.
     * Garantiza: usuarios base (Admin, Cajero, Carnetización), catálogos militares, 13 disciplinas,
     * tarifario oficial COE (con UEE, Ajedrez corregido, Gimnasio y Piscina 1 Sesión),
     * 18 instructores sin duplicados, turnos REGULAR/VACACIONES con cupos reales y ciclo de piscina.
     *
     * NUNCA borra inscripciones, comprobantes ni registros creados por el usuario.
     */
    public function run(): void
    {
        // 1. Usuarios base del ERP (solo crea si no existe ese correo)
        $usuariosBase = [
            [
                'name'     => 'Administrador COE',
                'email'    => 'admin@siscoe.bo',
                'password' => 'Admin2026*',
                'rol'      => 'ADMIN',
            ],
            [
                'name'     => 'Cajero COE',
                'email'    => 'cajero@siscoe.bo',
                'password' => 'Cajero2026*',
                'rol'      => 'CAJERO',
            ],
            [
                'name'     => 'Carnetización COE',
                'email'    => 'carnetizacion@siscoe.bo',
                'password' => 'Carnet2026*',
                'rol'      => 'USUARIO',
            ],
        ];

        foreach ($usuariosBase as $u) {
            User::firstOrCreate(
                ['email' => $u['email']],
                [
                    'name'              => $u['name'],
                    'password'          => Hash::make($u['password']),
                    'rol'               => $u['rol'],
                    'email_verified_at' => now(),
                ]
            );
        }

        DB::transaction(function () {
            $now = now();

            // 2. Catálogos militares, parentescos, ambientes y niveles
            $grados = [
                ['nombre' => 'GENERAL DE EJERCITO', 'abreviatura' => 'GRAL. EJTO.', 'orden' => 1],
                ['nombre' => 'GENERAL DE DIVISION', 'abreviatura' => 'GRAL. DIV.', 'orden' => 2],
                ['nombre' => 'GENERAL DE BRIGADA', 'abreviatura' => 'GRAL. BRIG.', 'orden' => 3],
                ['nombre' => 'CORONEL', 'abreviatura' => 'CNL.', 'orden' => 4],
                ['nombre' => 'TENIENTE CORONEL', 'abreviatura' => 'TCNL.', 'orden' => 5],
                ['nombre' => 'MAYOR', 'abreviatura' => 'MY.', 'orden' => 6],
                ['nombre' => 'CAPITAN', 'abreviatura' => 'CAP.', 'orden' => 7],
                ['nombre' => 'TENIENTE', 'abreviatura' => 'TTE.', 'orden' => 8],
                ['nombre' => 'SUBTENIENTE', 'abreviatura' => 'SUBTTE.', 'orden' => 9],
                ['nombre' => 'SUBOFICIAL MAESTRE', 'abreviatura' => 'SOF. MTRE.', 'orden' => 10],
                ['nombre' => 'SUBOFICIAL MAYOR', 'abreviatura' => 'SOF. MY.', 'orden' => 11],
                ['nombre' => 'SUBOFICIAL PRIMERO', 'abreviatura' => 'SOF. 1RO.', 'orden' => 12],
                ['nombre' => 'SUBOFICIAL SEGUNDO', 'abreviatura' => 'SOF. 2DO.', 'orden' => 13],
                ['nombre' => 'SUBOFICIAL INICIAL', 'abreviatura' => 'SOF. INCL.', 'orden' => 14],
                ['nombre' => 'SARGENTO PRIMERO', 'abreviatura' => 'SGTO. 1RO.', 'orden' => 15],
                ['nombre' => 'SARGENTO SEGUNDO', 'abreviatura' => 'SGTO. 2DO.', 'orden' => 16],
                ['nombre' => 'SARGENTO INICIAL', 'abreviatura' => 'SGTO. INCL.', 'orden' => 17],
            ];
            foreach ($grados as $g) {
                DB::table('grados')->updateOrInsert(
                    ['nombre' => $g['nombre']],
                    array_merge($g, ['updated_at' => $now, 'created_at' => $now])
                );
            }

            $armas = [
                'INFANTERIA', 'CABALLERIA', 'ARTILLERIA', 'INGENIERIA', 'COMUNICACIONES',
                'LOGISTICA', 'SANIDAD', 'MUSICA', 'INTENDENCIA', 'MATERIAL BELICO',
            ];
            foreach ($armas as $arma) {
                DB::table('armas_especialidades')->updateOrInsert(
                    ['nombre' => $arma],
                    ['nombre' => $arma, 'updated_at' => $now, 'created_at' => $now]
                );
            }

            $parentescos = [
                ['nombre' => 'ESPOSO/A', 'aplica_limite_edad' => false],
                ['nombre' => 'HIJO/A', 'aplica_limite_edad' => true],
                ['nombre' => 'PADRE', 'aplica_limite_edad' => false],
                ['nombre' => 'MADRE', 'aplica_limite_edad' => false],
                ['nombre' => 'HERMANO/A', 'aplica_limite_edad' => false],
                ['nombre' => 'TUTOR/A', 'aplica_limite_edad' => false],
            ];
            foreach ($parentescos as $p) {
                DB::table('parentescos')->updateOrInsert(
                    ['nombre' => $p['nombre']],
                    array_merge($p, ['updated_at' => $now, 'created_at' => $now])
                );
            }

            $ambientes = [
                ['nombre' => 'PISCINA GRANDE', 'capacidad_referencial' => 25],
                ['nombre' => 'PISCINA PEQUEÑA', 'capacidad_referencial' => 12],
                ['nombre' => 'SALON DE AEROBICOS', 'capacidad_referencial' => 25],
                ['nombre' => 'CANCHA POLIFUNCIONAL', 'capacidad_referencial' => 60],
                ['nombre' => 'SALON JARDIN PARRILLERO', 'capacidad_referencial' => 20],
                ['nombre' => 'COMEDOR HOTEL', 'capacidad_referencial' => 15],
                ['nombre' => 'GIMNASIO', 'capacidad_referencial' => 50],
            ];
            foreach ($ambientes as $amb) {
                DB::table('ambientes')->updateOrInsert(
                    ['nombre' => $amb['nombre']],
                    array_merge($amb, ['activo' => true, 'updated_at' => $now, 'created_at' => $now])
                );
            }

            foreach (['GENERAL', 'INFANTIL', 'JUVENIL', 'ENTRENAMIENTO', 'COLMIL'] as $niv) {
                DB::table('niveles')->updateOrInsert(
                    ['nombre' => $niv],
                    ['nombre' => $niv, 'updated_at' => $now, 'created_at' => $now]
                );
            }

            // 3. Las 13 disciplinas oficiales del COE
            $disciplinasOficiales = [
                'NATACION'           => 'Piscina Grande - Adultos y General',
                'NATACION NIÑOS'     => 'Piscina Pequeña - Infantil',
                'PISCINA LIBRE'      => 'Piscina Grande - Nado Libre por Sesiones',
                'GIMNASIO'           => 'Sala de Gimnasio - Acceso por Sesiones / Mensual',
                'BAILE FITNESS'      => 'Salón de Aeróbicos',
                'BASQUETBALL'        => 'Cancha Polifuncional',
                'BALLET'             => 'Salón de Aeróbicos - Infantil',
                'VOLEIBOL'           => 'Cancha Polifuncional',
                'FUTSAL'             => 'Cancha Polifuncional',
                'TAEKWONDO'          => 'Salón de Aeróbicos',
                'YOGA'               => 'Salón Jardín Parrillero',
                'AJEDREZ'            => 'Comedor Hotel',
                'PREPARACION COLMIL' => 'Preparación Física y Natación COLMIL',
            ];

            $disciplinaIds = [];
            foreach ($disciplinasOficiales as $nombre => $desc) {
                $disc = DB::table('disciplinas')->where('nombre', $nombre)->first();
                if ($disc) {
                    $disciplinaIds[$nombre] = $disc->id;
                } else {
                    $disciplinaIds[$nombre] = DB::table('disciplinas')->insertGetId([
                        'nombre'      => $nombre,
                        'descripcion' => $desc,
                        'activo'      => true,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                }
            }

            // 4. Tarifario oficial vigente COE (Ajedrez corregido + Piscina 1 Sesión + Gimnasio + UEE)
            $tarifarioOficial = [
                'BASQUETBALL' => [
                    ['MENSUAL', 12, 3, 80.00, 200.00, 100.00],
                    ['1/2 MES', 6, 3, 80.00, 100.00, null],
                ],
                'VOLEIBOL' => [
                    ['MENSUAL', 12, 3, 80.00, 200.00, 100.00],
                ],
                'FUTSAL' => [
                    ['MENSUAL', 12, 3, 80.00, 200.00, 100.00],
                ],
                'BAILE FITNESS' => [
                    ['MENSUAL', 20, 5, 120.00, 215.00, null],
                    ['12 SESIONES', 12, 3, 80.00, 155.00, null],
                    ['1 SESION', 1, 1, 25.00, 25.00, null],
                ],
                'TAEKWONDO' => [
                    ['MENSUAL', 12, 3, 100.00, 220.00, 110.00],
                ],
                'BALLET' => [
                    ['MENSUAL', 12, 3, 100.00, 150.00, 75.00],
                ],
                'YOGA' => [
                    ['8 SESIONES', 8, 2, 90.00, 180.00, null],
                    ['1 SESION', 1, 1, 20.00, 20.00, null],
                ],
                'AJEDREZ' => [
                    ['4 CLASES', 4, 1, 70.00, 120.00, 60.00],
                    ['8 CLASES', 8, 2, 120.00, 220.00, null],
                ],
                'NATACION' => [
                    ['16 CLASES', 16, 4, 160.00, 440.00, 220.00],
                    ['12 CLASES', 12, 3, 120.00, 360.00, null],
                    ['8 CLASES', 8, 2, 100.00, 240.00, 120.00],
                    ['4 CLASES', 4, 1, 60.00, 120.00, 60.00],
                ],
                'NATACION NIÑOS' => [
                    ['16 CLASES', 16, 4, 160.00, 440.00, 220.00],
                    ['12 CLASES', 12, 3, 120.00, 360.00, null],
                    ['8 CLASES', 8, 2, 100.00, 240.00, 120.00],
                    ['4 CLASES', 4, 1, 60.00, 120.00, 60.00],
                ],
                'PISCINA LIBRE' => [
                    ['16 SESIONES', 16, 4, 0.00, 380.00, null],
                    ['8 SESIONES', 8, 2, 0.00, 200.00, null],
                    ['1 SESION ADULTO (+15 AÑOS)', 1, 1, 0.00, 50.00, null],
                    ['1 SESION MENOR (-15 AÑOS)', 1, 1, 0.00, 30.00, null],
                ],
                'GIMNASIO' => [
                    ['MENSUAL', 30, 7, 0.00, 200.00, null],
                    ['12 SESIONES', 12, 3, 0.00, 150.00, null],
                    ['8 SESIONES', 8, 2, 0.00, 100.00, null],
                    ['1 SESION', 1, 1, 0.00, 40.00, null],
                ],
                'PREPARACION COLMIL' => [
                    ['MENSUAL COLMIL', 12, 3, 80.00, 200.00, null],
                ],
            ];

            $upsertTarifa = static function (int $modalidadId, string $tipoPersona, float $precio) use ($now): void {
                $existe = DB::table('tarifas')
                    ->where('modalidad_id', $modalidadId)
                    ->where('tipo_persona', $tipoPersona)
                    ->exists();

                if (!$existe) {
                    DB::table('tarifas')->insert([
                        'modalidad_id' => $modalidadId,
                        'tipo_persona' => $tipoPersona,
                        'precio'       => $precio,
                        'activo'       => true,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]);
                }
            };

            foreach ($tarifarioOficial as $discNombre => $modalidades) {
                $discId = $disciplinaIds[$discNombre] ?? null;
                if (!$discId) {
                    continue;
                }

                foreach ($modalidades as [$modNombre, $clases, $freq, $precioSocioBenef, $precioParticular, $precioUee]) {
                    $mod = DB::table('modalidades')
                        ->where('disciplina_id', $discId)
                        ->where('nombre', $modNombre)
                        ->first();

                    if ($mod) {
                        $modalidadId = $mod->id;
                    } else {
                        $modalidadId = DB::table('modalidades')->insertGetId([
                            'disciplina_id'      => $discId,
                            'nombre'             => $modNombre,
                            'cantidad_clases'    => $clases,
                            'frecuencia_semanal' => $freq,
                            'activo'             => true,
                            'created_at'         => $now,
                            'updated_at'         => $now,
                        ]);
                    }

                    $upsertTarifa($modalidadId, 'SOCIO', $precioSocioBenef);
                    $upsertTarifa($modalidadId, 'BENEFICIARIO', $precioSocioBenef);
                    $upsertTarifa($modalidadId, 'PARTICULAR', $precioParticular);
                    if ($precioUee !== null) {
                        $upsertTarifa($modalidadId, 'UEE', $precioUee);
                    }
                }
            }

            // 5. Los 18 instructores oficiales (idempotente, sin duplicados ni CIs sintéticos)
            $profesores = [
                'PEREZ'        => ['nombres' => 'ROSALIA', 'paterno' => 'PEREZ', 'materno' => 'RODRIGUEZ', 'especialidad' => 'NATACION'],
                'LANZA'        => ['nombres' => 'EDUARDO', 'paterno' => 'LANZA', 'materno' => null, 'especialidad' => 'NATACION NIÑOS'],
                'MUÑOZ'        => ['nombres' => 'MICAELA', 'paterno' => 'MUÑOZ', 'materno' => 'VARGAS', 'especialidad' => 'NATACION'],
                'MARIA_PABON'  => ['nombres' => 'MARIA', 'paterno' => 'PABON', 'materno' => 'GARCIA', 'especialidad' => 'NATACION'],
                'PAMELA_PABON' => ['nombres' => 'PAMELA', 'paterno' => 'PABON', 'materno' => null, 'especialidad' => 'NATACION'],
                'LEON'         => ['nombres' => 'ROBERTO', 'paterno' => 'LEON', 'materno' => 'PEÑA', 'especialidad' => 'NATACION'],
                'RIOS'         => ['nombres' => 'FELIPE', 'paterno' => 'RIOS', 'materno' => null, 'especialidad' => 'NATACION'],
                'FERRUFINO'    => ['nombres' => 'VERONICA', 'paterno' => 'FERRUFINO', 'materno' => 'ARDUZ', 'especialidad' => 'NATACION'],
                'PLATA'        => ['nombres' => 'MIGUEL ALEJANDRO', 'paterno' => 'PLATA', 'materno' => 'CHOQUE', 'especialidad' => 'TAEKWONDO'],
                'GUTIERREZ'    => ['nombres' => 'EDGAR', 'paterno' => 'GUTIERREZ', 'materno' => null, 'especialidad' => 'BAILE FITNESS'],
                'MORALES'      => ['nombres' => 'CLAUDIA K.', 'paterno' => 'MORALES', 'materno' => 'VEGA', 'especialidad' => 'BAILE FITNESS'],
                'AMONZABEL'    => ['nombres' => 'CLAUDIA', 'paterno' => 'AMONZABEL', 'materno' => 'MENESES', 'especialidad' => 'YOGA'],
                'RODRIGUEZ'    => ['nombres' => 'ANDREA', 'paterno' => 'RODRIGUEZ', 'materno' => 'ORTUBE', 'especialidad' => 'BASQUETBALL'],
                'MONRROY'      => ['nombres' => 'MAX', 'paterno' => 'MONRROY', 'materno' => 'GARCIA', 'especialidad' => 'FUTSAL'],
                'DE_LA_FUENTE' => ['nombres' => 'EMILIO', 'paterno' => 'DE LA FUENTE', 'materno' => 'RUBIN DE CELIS', 'especialidad' => 'VOLEIBOL'],
                'CHINO'        => ['nombres' => 'MARGARITA T.', 'paterno' => 'CHINO', 'materno' => 'TSVETKOVA', 'especialidad' => 'AJEDREZ'],
                'DAVALOS'      => ['nombres' => 'CATHERINE', 'paterno' => 'DAVALOS', 'materno' => null, 'especialidad' => 'BALLET'],
                'RUEDA'        => ['nombres' => 'ALVARO', 'paterno' => 'RUEDA', 'materno' => null, 'especialidad' => 'PREPARACION COLMIL'],
            ];

            $instructorIds = [];
            foreach ($profesores as $key => $p) {
                $persona = DB::table('personas')
                    ->where('tipo_persona', 'INSTRUCTOR')
                    ->whereRaw('UPPER(TRIM(nombres)) = ?', [$p['nombres']])
                    ->whereRaw("UPPER(TRIM(COALESCE(paterno, ''))) = ?", [$p['paterno']])
                    ->first();

                if ($persona) {
                    $personaId = $persona->id;
                } else {
                    $personaId = DB::table('personas')->insertGetId([
                        'nombres'      => $p['nombres'],
                        'paterno'      => $p['paterno'],
                        'materno'      => $p['materno'],
                        'tipo_persona' => 'INSTRUCTOR',
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]);
                }

                $inst = DB::table('instructores')->where('persona_id', $personaId)->first();
                if ($inst) {
                    $instructorIds[$key] = $inst->id;
                } else {
                    $instructorIds[$key] = DB::table('instructores')->insertGetId([
                        'persona_id'   => $personaId,
                        'especialidad' => $p['especialidad'],
                        'estado'       => 'ACTIVO',
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]);
                }
            }

            // 6. Turnos oficiales REGULAR y VACACIONES (solo inserta si la tabla aún no tiene turnos de clases)
            $ambientesMap = DB::table('ambientes')->pluck('id', 'nombre')->toArray();
            $nivelesMap = DB::table('niveles')->pluck('id', 'nombre')->toArray();
            $temporadaActiva = DB::table('horarios_cursos')->where('activo', true)->value('temporada') ?? 'REGULAR';

            // 6.1 Asegurar acceso libre para GIMNASIO y PISCINA LIBRE en ambas temporadas
            foreach (['GIMNASIO' => 'GIMNASIO', 'PISCINA LIBRE' => 'PISCINA GRANDE'] as $discNombre => $ambNombre) {
                $discId = $disciplinaIds[$discNombre] ?? null;
                $ambId = $ambientesMap[$ambNombre] ?? null;
                if (!$discId) {
                    continue;
                }

                foreach (['REGULAR', 'VACACIONES'] as $temp) {
                    $existe = DB::table('horarios_cursos')
                        ->where('disciplina_id', $discId)
                        ->where('temporada', $temp)
                        ->where('dias_resumen', 'HORARIO LIBRE')
                        ->exists();

                    if (!$existe) {
                        $hId = DB::table('horarios_cursos')->insertGetId([
                            'disciplina_id'    => $discId,
                            'ambiente_id'      => $ambId,
                            'nivel_id'         => $nivelesMap['GENERAL'] ?? null,
                            'dias_resumen'     => 'HORARIO LIBRE',
                            'hora_inicio'      => '06:00:00',
                            'hora_fin'         => '20:00:00',
                            'capacidad_maxima' => 999,
                            'temporada'        => $temp,
                            'activo'           => ($temp === $temporadaActiva),
                            'created_at'       => $now,
                            'updated_at'       => $now,
                        ]);

                        foreach ([1, 2, 3, 4, 5, 6, 7] as $dia) {
                            DB::table('horario_dias')->insert([
                                'horario_curso_id' => $hId,
                                'dia_semana'       => $dia,
                            ]);
                        }
                    }
                }
            }

            // 6.2 Cargar turnos docentes oficiales solo si todavía no existen horarios con docente
            $tieneHorariosConDocente = DB::table('horario_instructores')->exists();
            if (!$tieneHorariosConDocente) {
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

                $insertarTurno = static function (
                    string $temporada,
                    string $dias,
                    string $disciplina,
                    string $profKey,
                    string $horaIni,
                    string $horaFin,
                    int $capacidad
                ) use ($disciplinaIds, $instructorIds, $ambientesMap, $ambientePorDisciplina, $parsearDias, $detectarNivel, $temporadaActiva, $now): void {
                    $discId = $disciplinaIds[$disciplina] ?? null;
                    $instId = $instructorIds[$profKey] ?? null;
                    if (!$discId || !$instId) {
                        return;
                    }

                    $horarioId = DB::table('horarios_cursos')->insertGetId([
                        'disciplina_id'    => $discId,
                        'ambiente_id'      => $ambientesMap[$ambientePorDisciplina[$disciplina] ?? ''] ?? null,
                        'nivel_id'         => $detectarNivel($dias, $disciplina),
                        'dias_resumen'     => $dias,
                        'hora_inicio'      => $horaIni,
                        'hora_fin'         => $horaFin,
                        'capacidad_maxima' => $capacidad,
                        'temporada'        => $temporada,
                        'activo'           => ($temporada === $temporadaActiva),
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ]);

                    foreach ($parsearDias($dias) as $diaSemana) {
                        DB::table('horario_dias')->insert([
                            'horario_curso_id' => $horarioId,
                            'dia_semana'       => $diaSemana,
                        ]);
                    }

                    DB::table('horario_instructores')->insert([
                        'horario_curso_id' => $horarioId,
                        'instructor_id'    => $instId,
                        'rol'              => 'TITULAR',
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ]);
                };

                // REGULAR (Natación: 25 con 1 prof, 18 cuando hay 2 prof en misma hora; Voleibol: 60)
                $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'MUÑOZ', '06:00:00', '07:00:00', 25);
                $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'MARIA_PABON', '07:00:00', '08:00:00', 25);
                $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'MARIA_PABON', '08:00:00', '09:00:00', 25);
                $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'MARIA_PABON', '09:00:00', '10:00:00', 25);
                $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'MARIA_PABON', '10:00:00', '11:00:00', 18);
                $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '10:00:00', '11:00:00', 18);
                $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '11:00:00', '12:00:00', 25);
                $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '12:00:00', '13:00:00', 25);
                $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '13:00:00', '14:00:00', 25);
                $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '14:00:00', '15:00:00', 25);
                $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'LEON', '15:00:00', '16:00:00', 18);
                $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'RIOS', '15:00:00', '16:00:00', 18);
                $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'LEON', '16:00:00', '17:00:00', 18);
                $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'RIOS', '16:00:00', '17:00:00', 18);
                $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'LEON', '17:00:00', '18:00:00', 25);
                $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'LEON', '18:00:00', '19:00:00', 25);
                $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION', 'MUÑOZ', '19:00:00', '20:00:00', 25);
                $insertarTurno('REGULAR', 'SABADOS', 'NATACION', 'FERRUFINO', '10:00:00', '11:00:00', 25);
                $insertarTurno('REGULAR', 'SABADOS', 'NATACION', 'FERRUFINO', '11:00:00', '12:00:00', 25);

                foreach (['15:00:00', '16:00:00', '17:00:00'] as $hIni) {
                    $hFin = sprintf('%02d:00:00', ((int) substr($hIni, 0, 2)) + 1);
                    $insertarTurno('REGULAR', 'MARTES A VIERNES', 'NATACION NIÑOS', 'LANZA', $hIni, $hFin, 12);
                }

                $insertarTurno('REGULAR', 'LUNES A VIERNES', 'BAILE FITNESS', 'GUTIERREZ', '09:00:00', '10:00:00', 25);
                $insertarTurno('REGULAR', 'LUN, MIE Y VIE', 'BAILE FITNESS', 'MORALES', '10:30:00', '11:30:00', 25);
                $insertarTurno('REGULAR', 'LUN, MIE Y VIE', 'YOGA', 'AMONZABEL', '09:30:00', '11:00:00', 20);
                $insertarTurno('REGULAR', 'LUN, MIE Y VIE (INFANTIL)', 'BALLET', 'DAVALOS', '15:00:00', '16:00:00', 20);
                $insertarTurno('REGULAR', 'LUN, MIE Y VIE (INFANTIL)', 'BASQUETBALL', 'RODRIGUEZ', '14:30:00', '15:30:00', 20);
                $insertarTurno('REGULAR', 'LUN, MIE Y VIE (JUVENIL)', 'BASQUETBALL', 'RODRIGUEZ', '15:30:00', '16:30:00', 20);
                $insertarTurno('REGULAR', 'LUN, MIE Y VIE (ENTRENAMIENTO)', 'BASQUETBALL', 'RODRIGUEZ', '18:30:00', '19:30:00', 20);
                $insertarTurno('REGULAR', 'LUN, MIE Y VIE (INFANTIL)', 'VOLEIBOL', 'DE_LA_FUENTE', '16:30:00', '17:30:00', 60);
                $insertarTurno('REGULAR', 'LUN, MIE Y VIE (JUVENIL)', 'VOLEIBOL', 'DE_LA_FUENTE', '17:30:00', '18:30:00', 60);
                $insertarTurno('REGULAR', 'MAR Y JUE (INFANTIL)', 'FUTSAL', 'MONRROY', '14:30:00', '16:00:00', 20);
                $insertarTurno('REGULAR', 'MAR Y JUE (JUVENIL)', 'FUTSAL', 'MONRROY', '16:00:00', '17:30:00', 20);
                $insertarTurno('REGULAR', 'SABADOS (INFANTIL)', 'FUTSAL', 'MONRROY', '09:00:00', '10:30:00', 20);
                $insertarTurno('REGULAR', 'SABADOS (JUVENIL)', 'FUTSAL', 'MONRROY', '10:30:00', '12:00:00', 20);
                $insertarTurno('REGULAR', 'MAR Y JUE (INFANTIL)', 'TAEKWONDO', 'PLATA', '15:30:00', '16:30:00', 20);
                $insertarTurno('REGULAR', 'MAR Y JUE (JUVENIL)', 'TAEKWONDO', 'PLATA', '16:30:00', '17:30:00', 20);
                $insertarTurno('REGULAR', 'SABADOS (JUVENIL)', 'TAEKWONDO', 'PLATA', '08:30:00', '09:30:00', 20);
                $insertarTurno('REGULAR', 'SABADOS (INFANTIL)', 'TAEKWONDO', 'PLATA', '09:30:00', '10:30:00', 20);
                $insertarTurno('REGULAR', 'JUEVES', 'AJEDREZ', 'CHINO', '17:00:00', '18:30:00', 15);
                $insertarTurno('REGULAR', 'SABADOS', 'AJEDREZ', 'CHINO', '10:30:00', '12:00:00', 15);
                $insertarTurno('REGULAR', 'VIERNES', 'PREPARACION COLMIL', 'RUEDA', '11:00:00', '13:00:00', 30);
                $insertarTurno('REGULAR', 'SABADOS Y DOMINGOS', 'PREPARACION COLMIL', 'RUEDA', '09:30:00', '10:30:00', 30);

                // VACACIONES
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'MUÑOZ', '06:00:00', '07:00:00', 25);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'MARIA_PABON', '07:00:00', '08:00:00', 25);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'MARIA_PABON', '08:00:00', '09:00:00', 25);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'MARIA_PABON', '09:00:00', '10:00:00', 18);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '09:00:00', '10:00:00', 18);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'MARIA_PABON', '10:00:00', '11:00:00', 18);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '10:00:00', '11:00:00', 18);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'MARIA_PABON', '11:00:00', '12:00:00', 18);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '11:00:00', '12:00:00', 18);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '12:00:00', '13:00:00', 25);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '13:00:00', '14:00:00', 25);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PEREZ', '14:00:00', '15:00:00', 25);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'LEON', '15:00:00', '16:00:00', 18);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PAMELA_PABON', '15:00:00', '16:00:00', 18);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'LEON', '16:00:00', '17:00:00', 18);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PAMELA_PABON', '16:00:00', '17:00:00', 18);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'LEON', '17:00:00', '18:00:00', 18);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PAMELA_PABON', '17:00:00', '18:00:00', 18);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'LEON', '18:00:00', '19:00:00', 18);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'PAMELA_PABON', '18:00:00', '19:00:00', 18);
                $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION', 'MUÑOZ', '19:00:00', '20:00:00', 25);
                $insertarTurno('VACACIONES', 'SABADOS', 'NATACION', 'FERRUFINO', '10:00:00', '11:00:00', 25);
                $insertarTurno('VACACIONES', 'SABADOS', 'NATACION', 'FERRUFINO', '11:00:00', '12:00:00', 25);

                foreach (['09:00:00', '10:00:00', '11:00:00', '12:00:00', '14:00:00', '15:00:00', '16:00:00', '17:00:00'] as $hIni) {
                    $hFin = sprintf('%02d:00:00', ((int) substr($hIni, 0, 2)) + 1);
                    $insertarTurno('VACACIONES', 'MARTES A VIERNES', 'NATACION NIÑOS', 'LANZA', $hIni, $hFin, 12);
                }

                $insertarTurno('VACACIONES', 'LUNES A VIERNES', 'BAILE FITNESS', 'GUTIERREZ', '09:00:00', '10:00:00', 25);
                $insertarTurno('VACACIONES', 'LUN, MIE Y VIE', 'BAILE FITNESS', 'MORALES', '10:30:00', '11:30:00', 25);
                $insertarTurno('VACACIONES', 'LUN, MIE Y VIE', 'YOGA', 'AMONZABEL', '09:30:00', '11:00:00', 20);
                $insertarTurno('VACACIONES', 'LUN, MIE Y VIE (INFANTIL)', 'BALLET', 'DAVALOS', '15:00:00', '16:00:00', 20);
                $insertarTurno('VACACIONES', 'LUN, MIE Y VIE (INFANTIL)', 'VOLEIBOL', 'DE_LA_FUENTE', '09:00:00', '10:30:00', 60);
                $insertarTurno('VACACIONES', 'LUN, MIE Y VIE (JUVENIL)', 'VOLEIBOL', 'DE_LA_FUENTE', '10:30:00', '12:00:00', 60);
                $insertarTurno('VACACIONES', 'LUN, MIE Y VIE (INFANTIL)', 'BASQUETBALL', 'RODRIGUEZ', '15:00:00', '16:30:00', 20);
                $insertarTurno('VACACIONES', 'LUN, MIE Y VIE (JUVENIL)', 'BASQUETBALL', 'RODRIGUEZ', '16:30:00', '18:00:00', 20);
                $insertarTurno('VACACIONES', 'LUN, MIE Y VIE (ENTRENAMIENTO)', 'BASQUETBALL', 'RODRIGUEZ', '18:30:00', '19:30:00', 20);
                $insertarTurno('VACACIONES', 'MAR Y JUE (INFANTIL)', 'FUTSAL', 'MONRROY', '14:30:00', '16:00:00', 20);
                $insertarTurno('VACACIONES', 'MAR Y JUE (JUVENIL)', 'FUTSAL', 'MONRROY', '16:00:00', '17:30:00', 20);
                $insertarTurno('VACACIONES', 'SABADOS (INFANTIL)', 'FUTSAL', 'MONRROY', '09:00:00', '10:30:00', 20);
                $insertarTurno('VACACIONES', 'SABADOS (JUVENIL)', 'FUTSAL', 'MONRROY', '10:30:00', '12:00:00', 20);
                $insertarTurno('VACACIONES', 'MAR Y JUE (INFANTIL)', 'TAEKWONDO', 'PLATA', '15:30:00', '16:30:00', 20);
                $insertarTurno('VACACIONES', 'MAR Y JUE (JUVENIL)', 'TAEKWONDO', 'PLATA', '16:30:00', '17:30:00', 20);
                $insertarTurno('VACACIONES', 'SABADOS (JUVENIL)', 'TAEKWONDO', 'PLATA', '08:30:00', '09:30:00', 20);
                $insertarTurno('VACACIONES', 'SABADOS (INFANTIL)', 'TAEKWONDO', 'PLATA', '09:30:00', '10:30:00', 20);
                $insertarTurno('VACACIONES', 'JUEVES', 'AJEDREZ', 'CHINO', '17:00:00', '18:30:00', 15);
                $insertarTurno('VACACIONES', 'SABADOS', 'AJEDREZ', 'CHINO', '10:00:00', '11:30:00', 15);
                $insertarTurno('VACACIONES', 'VIERNES', 'PREPARACION COLMIL', 'RUEDA', '11:00:00', '13:00:00', 30);
                $insertarTurno('VACACIONES', 'SABADOS Y DOMINGOS', 'PREPARACION COLMIL', 'RUEDA', '09:30:00', '10:30:00', 30);
            }

            // 7. Ciclo activo de piscina (4 semanas) si aún no existe
            if (Schema::hasTable('ciclos_piscina') && !DB::table('ciclos_piscina')->where('activo', true)->exists()) {
                $inicio = now()->startOfMonth();
                while ((int) $inicio->dayOfWeek !== 2) {
                    $inicio->addDay();
                }
                $fin = $inicio->copy()->addDays(25);
                $meses = [
                    1 => 'ENERO', 2 => 'FEBRERO', 3 => 'MARZO', 4 => 'ABRIL',
                    5 => 'MAYO', 6 => 'JUNIO', 7 => 'JULIO', 8 => 'AGOSTO',
                    9 => 'SEPTIEMBRE', 10 => 'OCTUBRE', 11 => 'NOVIEMBRE', 12 => 'DICIEMBRE',
                ];

                DB::table('ciclos_piscina')->insert([
                    'nombre'       => 'CICLO ' . ($meses[(int) $inicio->month] ?? 'PISCINA') . ' ' . $inicio->year,
                    'fecha_inicio' => $inicio->toDateString(),
                    'fecha_fin'    => $fin->toDateString(),
                    'activo'       => true,
                    'observacion'  => 'Ciclo oficial de 4 semanas de piscina (4, 8, 12 y 16 clases).',
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
            }
        });
    }
}
