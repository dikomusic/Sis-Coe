<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            // 1. Asegurar ambiente GIMNASIO
            $ambienteGimnasioId = DB::table('ambientes')->where('nombre', 'GIMNASIO')->value('id');
            if (!$ambienteGimnasioId) {
                $ambienteGimnasioId = DB::table('ambientes')->insertGetId([
                    'nombre' => 'GIMNASIO',
                    'capacidad_referencial' => 50,
                    'activo' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $ambientePiscinaGrandeId = DB::table('ambientes')->where('nombre', 'PISCINA GRANDE')->value('id');
            $nivelGeneralId = DB::table('niveles')->where('nombre', 'GENERAL')->value('id');

            // 2. Asegurar disciplinas GIMNASIO y PISCINA LIBRE activas
            $nuevasDisciplinas = [
                'GIMNASIO'      => 'Sala de Gimnasio - Acceso por Sesiones / Mensual',
                'PISCINA LIBRE' => 'Piscina Grande - Nado Libre por Sesiones',
            ];

            foreach ($nuevasDisciplinas as $nombre => $desc) {
                $disc = DB::table('disciplinas')->where('nombre', $nombre)->first();
                if ($disc) {
                    DB::table('disciplinas')->where('id', $disc->id)->update([
                        'descripcion' => $desc,
                        'activo' => true,
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('disciplinas')->insert([
                        'nombre' => $nombre,
                        'descripcion' => $desc,
                        'activo' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            // 3. Crear turnos de acceso libre (sin profesor fijo) para GIMNASIO y PISCINA LIBRE
            //    tanto en REGULAR como en VACACIONES, respetando cuál temporada está activa hoy
            $temporadaActiva = DB::table('horarios_cursos')->where('activo', true)->value('temporada') ?? 'REGULAR';

            $serviciosLibres = [
                'GIMNASIO'      => $ambienteGimnasioId,
                'PISCINA LIBRE' => $ambientePiscinaGrandeId,
            ];

            foreach ($serviciosLibres as $discNombre => $ambId) {
                $discId = DB::table('disciplinas')->where('nombre', $discNombre)->value('id');
                if (!$discId) {
                    continue;
                }

                foreach (['REGULAR', 'VACACIONES'] as $temp) {
                    $existeHorario = DB::table('horarios_cursos')
                        ->where('disciplina_id', $discId)
                        ->where('temporada', $temp)
                        ->where('dias_resumen', 'HORARIO LIBRE')
                        ->exists();

                    if (!$existeHorario) {
                        $horarioId = DB::table('horarios_cursos')->insertGetId([
                            'disciplina_id'    => $discId,
                            'ambiente_id'      => $ambId,
                            'nivel_id'         => $nivelGeneralId,
                            'dias_resumen'     => 'HORARIO LIBRE',
                            'hora_inicio'      => '06:00:00',
                            'hora_fin'         => '20:00:00',
                            'capacidad_maxima' => 999,
                            'temporada'        => $temp,
                            'activo'           => ($temp === $temporadaActiva),
                            'created_at'       => now(),
                            'updated_at'       => now(),
                        ]);

                        foreach ([1, 2, 3, 4, 5, 6, 7] as $dia) {
                            DB::table('horario_dias')->insert([
                                'horario_curso_id' => $horarioId,
                                'dia_semana'       => $dia,
                            ]);
                        }
                    }
                }
            }

            // 4. Actualizar constraint de tarifas.tipo_persona para incluir UEE y desactivar tarifas viejas sin borrar historial
            DB::statement("ALTER TABLE tarifas DROP CONSTRAINT IF EXISTS tarifas_tipo_persona_check");
            DB::statement("ALTER TABLE tarifas ADD CONSTRAINT tarifas_tipo_persona_check CHECK (tipo_persona IN ('SOCIO', 'BENEFICIARIO', 'PARTICULAR', 'UEE'))");

            DB::table('tarifas')->update(['activo' => false]);
            DB::table('modalidades')->update(['activo' => false]);

            // Formato: [Disciplina => [ [modalidad, clases, freq, socio/benef, particular, uee|null] ]]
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
                    ['8 CLASES', 8, 2, 70.00, 120.00, 60.00],
                    ['4 CLASES', 4, 1, 120.00, 220.00, null],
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

            $upsertTarifa = static function (int $modalidadId, string $tipoPersona, float $precio): void {
                $tarifa = DB::table('tarifas')
                    ->where('modalidad_id', $modalidadId)
                    ->where('tipo_persona', $tipoPersona)
                    ->first();

                if ($tarifa) {
                    DB::table('tarifas')->where('id', $tarifa->id)->update([
                        'precio'     => $precio,
                        'activo'     => true,
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('tarifas')->insert([
                        'modalidad_id' => $modalidadId,
                        'tipo_persona' => $tipoPersona,
                        'precio'       => $precio,
                        'activo'       => true,
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ]);
                }
            };

            foreach ($tarifarioOficial as $discNombre => $modalidades) {
                $discId = DB::table('disciplinas')->where('nombre', $discNombre)->value('id');
                if (!$discId) {
                    continue;
                }

                foreach ($modalidades as [$modNombre, $clases, $freq, $precioSocioBenef, $precioParticular, $precioUee]) {
                    $mod = DB::table('modalidades')
                        ->where('disciplina_id', $discId)
                        ->where('nombre', $modNombre)
                        ->first();

                    if ($mod) {
                        DB::table('modalidades')->where('id', $mod->id)->update([
                            'cantidad_clases'    => $clases,
                            'frecuencia_semanal' => $freq,
                            'activo'             => true,
                            'updated_at'         => now(),
                        ]);
                        $modalidadId = $mod->id;
                    } else {
                        $modalidadId = DB::table('modalidades')->insertGetId([
                            'disciplina_id'      => $discId,
                            'nombre'             => $modNombre,
                            'cantidad_clases'    => $clases,
                            'frecuencia_semanal' => $freq,
                            'activo'             => true,
                            'created_at'         => now(),
                            'updated_at'         => now(),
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
        });
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE tarifas DROP CONSTRAINT IF EXISTS tarifas_tipo_persona_check");
    }
};
