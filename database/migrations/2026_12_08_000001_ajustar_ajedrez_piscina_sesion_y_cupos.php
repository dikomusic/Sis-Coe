<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $upsertTarifa = static function (int $modalidadId, string $tipoPersona, float $precio, bool $activo = true): void {
                $tarifa = DB::table('tarifas')
                    ->where('modalidad_id', $modalidadId)
                    ->where('tipo_persona', $tipoPersona)
                    ->first();

                if ($tarifa) {
                    DB::table('tarifas')->where('id', $tarifa->id)->update([
                        'precio'     => $precio,
                        'activo'     => $activo,
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('tarifas')->insert([
                        'modalidad_id' => $modalidadId,
                        'tipo_persona' => $tipoPersona,
                        'precio'       => $precio,
                        'activo'       => $activo,
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ]);
                }
            };

            // =====================================================================
            // 1. CORREGIR AJEDREZ (4 CLASES vs 8 CLASES estaban invertidos en Excel)
            //    4 CLASES -> Socio/Benef Bs 70 | Particular Bs 120 | U.E.E Bs 60
            //    8 CLASES -> Socio/Benef Bs 120 | Particular Bs 220
            // =====================================================================
            $ajedrezId = DB::table('disciplinas')->where('nombre', 'AJEDREZ')->value('id');
            if ($ajedrezId) {
                $mod4 = DB::table('modalidades')->where('disciplina_id', $ajedrezId)->where('nombre', '4 CLASES')->first();
                if ($mod4) {
                    $upsertTarifa($mod4->id, 'SOCIO', 70.00, true);
                    $upsertTarifa($mod4->id, 'BENEFICIARIO', 70.00, true);
                    $upsertTarifa($mod4->id, 'PARTICULAR', 120.00, true);
                    $upsertTarifa($mod4->id, 'UEE', 60.00, true);
                }

                $mod8 = DB::table('modalidades')->where('disciplina_id', $ajedrezId)->where('nombre', '8 CLASES')->first();
                if ($mod8) {
                    $upsertTarifa($mod8->id, 'SOCIO', 120.00, true);
                    $upsertTarifa($mod8->id, 'BENEFICIARIO', 120.00, true);
                    $upsertTarifa($mod8->id, 'PARTICULAR', 220.00, true);
                    DB::table('tarifas')->where('modalidad_id', $mod8->id)->where('tipo_persona', 'UEE')->update(['activo' => false]);
                }
            }

            // =====================================================================
            // 2. PISCINA 1 SESION: Bs 50 Adulto (>15 años) | Bs 30 Menor (<15 años)
            // =====================================================================
            $piscinaLibreId = DB::table('disciplinas')->where('nombre', 'PISCINA LIBRE')->value('id');
            if ($piscinaLibreId) {
                $sesionesPiscina = [
                    ['1 SESION ADULTO (+15 AÑOS)', 1, 1, 0.00, 50.00],
                    ['1 SESION MENOR (-15 AÑOS)', 1, 1, 0.00, 30.00],
                ];

                foreach ($sesionesPiscina as [$modNombre, $clases, $freq, $precioSocio, $precioPart]) {
                    $mod = DB::table('modalidades')
                        ->where('disciplina_id', $piscinaLibreId)
                        ->where('nombre', $modNombre)
                        ->first();

                    if ($mod) {
                        DB::table('modalidades')->where('id', $mod->id)->update([
                            'cantidad_clases'    => $clases,
                            'frecuencia_semanal' => $freq,
                            'activo'             => true,
                            'updated_at'         => now(),
                        ]);
                        $modId = $mod->id;
                    } else {
                        $modId = DB::table('modalidades')->insertGetId([
                            'disciplina_id'      => $piscinaLibreId,
                            'nombre'             => $modNombre,
                            'cantidad_clases'    => $clases,
                            'frecuencia_semanal' => $freq,
                            'activo'             => true,
                            'created_at'         => now(),
                            'updated_at'         => now(),
                        ]);
                    }

                    $upsertTarifa($modId, 'SOCIO', $precioSocio, true);
                    $upsertTarifa($modId, 'BENEFICIARIO', $precioSocio, true);
                    $upsertTarifa($modId, 'PARTICULAR', $precioPart, true);
                }
            }

            // =====================================================================
            // 3. CUPOS REALES DEL COE:
            //    - NATACION (Piscina Grande): 18 cupos si hay 2 profesores a la misma hora,
            //                                 25 cupos si hay 1 solo profesor
            //    - VOLEIBOL: 60 cupos
            // =====================================================================
            $natacionId = DB::table('disciplinas')->where('nombre', 'NATACION')->value('id');
            if ($natacionId) {
                $horariosNat = DB::table('horarios_cursos')
                    ->where('disciplina_id', $natacionId)
                    ->whereIn('temporada', ['REGULAR', 'VACACIONES'])
                    ->get();

                $conteoPorFranja = [];
                foreach ($horariosNat as $h) {
                    $clave = $h->temporada . '|' . $h->dias_resumen . '|' . $h->hora_inicio;
                    $conteoPorFranja[$clave] = ($conteoPorFranja[$clave] ?? 0) + 1;
                }

                foreach ($horariosNat as $h) {
                    $clave = $h->temporada . '|' . $h->dias_resumen . '|' . $h->hora_inicio;
                    $cupoOficial = ($conteoPorFranja[$clave] >= 2) ? 18 : 25;

                    DB::table('horarios_cursos')
                        ->where('id', $h->id)
                        ->update([
                            'capacidad_maxima' => $cupoOficial,
                            'updated_at'       => now(),
                        ]);
                }
            }

            $voleibolId = DB::table('disciplinas')->where('nombre', 'VOLEIBOL')->value('id');
            if ($voleibolId) {
                DB::table('horarios_cursos')
                    ->where('disciplina_id', $voleibolId)
                    ->whereIn('temporada', ['REGULAR', 'VACACIONES'])
                    ->update([
                        'capacidad_maxima' => 60,
                        'updated_at'       => now(),
                    ]);
            }
        });
    }

    public function down(): void
    {
        // Ajustes tarifarios y de aforo reversibles desde Gerencia / Admin
    }
};
