<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Índices B-Tree compuestos para acelerar listados, KPIs y filtros de Carnetización
        DB::statement('CREATE INDEX IF NOT EXISTS idx_personas_apellidos_nombres ON personas (paterno, materno, nombres)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_socios_estado_cossmil ON socios_titulares (estado_socio, codigo_cossmil)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_beneficiarios_estado_socio ON beneficiarios_titulares (estado_beneficiario, socio_titular_id)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_credenciales_estado_vencimiento ON credenciales (estado, fecha_vencimiento)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_credenciales_persona_estado ON credenciales (persona_id, estado)');

        // Índices trigram (GIN) opcionales para acelerar búsquedas ILIKE '%texto%' en PostgreSQL
        try {
            DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_personas_paterno_trgm ON personas USING gin (paterno gin_trgm_ops)');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_personas_materno_trgm ON personas USING gin (materno gin_trgm_ops)');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_personas_nombres_trgm ON personas USING gin (nombres gin_trgm_ops)');
        } catch (\Throwable) {
            // Si el usuario de BD no tiene permisos para instalar extensiones, los índices B-Tree ya quedan activos
        }
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS idx_personas_nombres_trgm');
        DB::statement('DROP INDEX IF EXISTS idx_personas_materno_trgm');
        DB::statement('DROP INDEX IF EXISTS idx_personas_paterno_trgm');
        DB::statement('DROP INDEX IF EXISTS idx_credenciales_persona_estado');
        DB::statement('DROP INDEX IF EXISTS idx_credenciales_estado_vencimiento');
        DB::statement('DROP INDEX IF EXISTS idx_beneficiarios_estado_socio');
        DB::statement('DROP INDEX IF EXISTS idx_socios_estado_cossmil');
        DB::statement('DROP INDEX IF EXISTS idx_personas_apellidos_nombres');
    }
};
