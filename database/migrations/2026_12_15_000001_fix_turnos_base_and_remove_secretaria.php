<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Garantizar que los 3 turnos base existan siempre en cualquier instalación nueva del repo
        if (Schema::hasTable('guardia_turnos')) {
            $turnosBase = [
                ['codigo' => 'MANANA', 'nombre' => 'Turno mañana', 'horario' => '07:00 – 15:00', 'orden' => 1],
                ['codigo' => 'TARDE', 'nombre' => 'Turno tarde', 'horario' => '15:00 – 23:00', 'orden' => 2],
                ['codigo' => 'NOCHE', 'nombre' => 'Turno noche', 'horario' => '23:00 – 07:00', 'orden' => 3],
            ];

            foreach ($turnosBase as $turno) {
                $existe = DB::table('guardia_turnos')->where('codigo', $turno['codigo'])->exists();
                if (! $existe) {
                    DB::table('guardia_turnos')->insert([
                        'codigo' => $turno['codigo'],
                        'nombre' => $turno['nombre'],
                        'horario' => $turno['horario'],
                        'orden' => $turno['orden'],
                        'guardia_asignado' => 'Por asignar',
                        'user_id' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        // Eliminar tabla de cronograma de Secretaría y rol SECRETARIA
        Schema::dropIfExists('guardia_cronogramas_eventos');

        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_rol_check');
        DB::statement("UPDATE users SET rol = 'USUARIO' WHERE rol = 'SECRETARIA'");
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_rol_check CHECK ((rol)::text = ANY ((ARRAY['ADMIN'::character varying, 'CAJERO'::character varying, 'CAJAS'::character varying, 'USUARIO'::character varying, 'INVITADO'::character varying, 'GUARDIA'::character varying, 'SUPERVISOR_GUARDIA'::character varying, 'GUARDIA_SALONERO'::character varying])::text[]))");
    }

    public function down(): void
    {
        // No se restaura SECRETARIA en down
    }
};
