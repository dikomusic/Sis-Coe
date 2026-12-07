<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepurarTarifasOficialesSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $disciplinas = DB::table('disciplinas')->pluck('id', 'nombre')->toArray();

            // Helper para asegurar modalidad + tarifa limpia
            $asegurarTarifa = function (int $discId, string $modNombre, int $clases, string $tipoPersona, float $precio): int {
                $mod = DB::table('modalidades')
                    ->where('disciplina_id', $discId)
                    ->where('nombre', $modNombre)
                    ->first();

                if (!$mod) {
                    $modId = DB::table('modalidades')->insertGetId([
                        'disciplina_id' => $discId,
                        'nombre' => $modNombre,
                        'cantidad_clases' => $clases,
                        'activo' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    $modId = $mod->id;
                    DB::table('modalidades')->where('id', $modId)->update([
                        'cantidad_clases' => $clases,
                        'activo' => true,
                        'updated_at' => now(),
                    ]);
                }

                $tarifa = DB::table('tarifas')
                    ->where('modalidad_id', $modId)
                    ->where('tipo_persona', $tipoPersona)
                    ->first();

                if ($tarifa) {
                    DB::table('tarifas')->where('id', $tarifa->id)->update([
                        'precio' => $precio,
                        'activo' => true,
                        'updated_at' => now(),
                    ]);
                    return $tarifa->id;
                }

                return DB::table('tarifas')->insertGetId([
                    'modalidad_id' => $modId,
                    'tipo_persona' => $tipoPersona,
                    'precio' => $precio,
                    'activo' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            };

            // 1. Depurar NATACION y NATACION NIÑOS: desactivar tarifas redundantes del Excel
            // y dejar únicamente el set canónico limpio: 4, 8, 12, 16 clases + 4 clases Sábados
            foreach (['NATACION', 'NATACION NIÑOS'] as $discNombre) {
                $discId = $disciplinas[$discNombre] ?? null;
                if (!$discId) continue;

                // Desactivar todas las tarifas actuales de esta disciplina (sin borrar historial)
                $modIds = DB::table('modalidades')->where('disciplina_id', $discId)->pluck('id')->toArray();
                if (!empty($modIds)) {
                    DB::table('tarifas')->whereIn('modalidad_id', $modIds)->update(['activo' => false]);
                }

                // Activar/asegurar solo los paquetes limpios oficiales
                // PARTICULAR: 4 (110), 8 (220), 12 (330), 16 (400), 4 SAB (110)
                $asegurarTarifa($discId, '4 CLASES', 4, 'PARTICULAR', 110.00);
                $asegurarTarifa($discId, '8 CLASES', 8, 'PARTICULAR', 220.00);
                $asegurarTarifa($discId, '12 CLASES', 12, 'PARTICULAR', 330.00);
                $asegurarTarifa($discId, '16 CLASES', 16, 'PARTICULAR', 400.00);
                $asegurarTarifa($discId, '4 CLASES SAB', 4, 'PARTICULAR', 110.00);

                // SOCIO y BENEFICIARIO: 4 SAB (55), 8 CLASES (80), 16 CLASES (80)
                foreach (['SOCIO', 'BENEFICIARIO'] as $cat) {
                    $asegurarTarifa($discId, '4 CLASES SAB', 4, $cat, 55.00);
                    $asegurarTarifa($discId, '8 CLASES', 8, $cat, 80.00);
                    $asegurarTarifa($discId, '16 CLASES', 16, $cat, 80.00);
                }
            }
        });
    }
}
