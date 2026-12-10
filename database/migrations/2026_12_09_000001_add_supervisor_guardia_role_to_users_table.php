<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_rol_check');
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_rol_check CHECK ((rol)::text = ANY ((ARRAY['ADMIN'::character varying, 'CAJERO'::character varying, 'CAJAS'::character varying, 'USUARIO'::character varying, 'INVITADO'::character varying, 'GUARDIA'::character varying, 'SUPERVISOR_GUARDIA'::character varying])::text[]))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_rol_check');
        DB::statement("UPDATE users SET rol = 'GUARDIA' WHERE rol = 'SUPERVISOR_GUARDIA'");
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_rol_check CHECK ((rol)::text = ANY ((ARRAY['ADMIN'::character varying, 'CAJERO'::character varying, 'CAJAS'::character varying, 'USUARIO'::character varying, 'INVITADO'::character varying, 'GUARDIA'::character varying])::text[]))");
    }
};
