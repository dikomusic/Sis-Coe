<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Permitir hoja_ruta NULL para CAMBIO_TITULAR_HORARIO ejecutado libremente en Cajas (0 asistencias)
        DB::statement('ALTER TABLE reprogramaciones ALTER COLUMN hoja_ruta DROP NOT NULL');
    }

    public function down(): void
    {
        DB::statement("UPDATE reprogramaciones SET hoja_ruta = 'S/HR' WHERE hoja_ruta IS NULL");
        DB::statement('ALTER TABLE reprogramaciones ALTER COLUMN hoja_ruta SET NOT NULL');
    }
};
