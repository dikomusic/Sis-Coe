<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Permitir 3er tipo de reprogramación: CAMBIO_HORARIO_DOCENTE (máximo 1 vez por inscripción)
        DB::statement('ALTER TABLE reprogramaciones DROP CONSTRAINT IF EXISTS reprogramaciones_tipo_check');
        DB::statement("ALTER TABLE reprogramaciones ADD CONSTRAINT reprogramaciones_tipo_check CHECK (tipo_reprogramacion IN ('EXTENSION_FECHA', 'CAMBIO_TITULAR_HORARIO', 'CAMBIO_HORARIO_DOCENTE'))");

        // 2. Permitir detalles adicionales de REPOSICION_TARJETA (Bs. 20) sin romper la unicidad del cobro de inscripción
        DB::statement('ALTER TABLE comprobante_detalles DROP CONSTRAINT IF EXISTS comprobante_detalles_inscripcion_id_unique');
        DB::statement('DROP INDEX IF EXISTS comprobante_detalles_inscripcion_id_unique');
        DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS comprobante_detalles_inscripcion_unica ON comprobante_detalles (inscripcion_id) WHERE tipo_beneficio != 'REPOSICION_TARJETA'");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS comprobante_detalles_inscripcion_unica');
        DB::statement("DELETE FROM comprobante_detalles WHERE tipo_beneficio = 'REPOSICION_TARJETA'");
        DB::statement('ALTER TABLE comprobante_detalles ADD CONSTRAINT comprobante_detalles_inscripcion_id_unique UNIQUE (inscripcion_id)');

        DB::statement('ALTER TABLE reprogramaciones DROP CONSTRAINT IF EXISTS reprogramaciones_tipo_check');
        DB::statement("ALTER TABLE reprogramaciones ADD CONSTRAINT reprogramaciones_tipo_check CHECK (tipo_reprogramacion IN ('EXTENSION_FECHA', 'CAMBIO_TITULAR_HORARIO'))");
    }
};
