<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_rol_check');
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_rol_check CHECK ((rol)::text = ANY ((ARRAY['ADMIN'::character varying, 'CAJERO'::character varying, 'CAJAS'::character varying, 'USUARIO'::character varying, 'INVITADO'::character varying, 'GUARDIA'::character varying, 'SUPERVISOR_GUARDIA'::character varying, 'GUARDIA_SALONERO'::character varying])::text[]))");

        Schema::table('guardia_novedades', function (Blueprint $table) {
            if (!Schema::hasColumn('guardia_novedades', 'foto_comprimida')) {
                $table->text('foto_comprimida')->nullable()->after('observaciones_adicionales');
            }
        });
    }

    public function down(): void
    {
        Schema::table('guardia_novedades', function (Blueprint $table) {
            if (Schema::hasColumn('guardia_novedades', 'foto_comprimida')) {
                $table->dropColumn('foto_comprimida');
            }
        });

        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_rol_check');
        DB::statement("UPDATE users SET rol = 'GUARDIA' WHERE rol = 'GUARDIA_SALONERO'");
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_rol_check CHECK ((rol)::text = ANY ((ARRAY['ADMIN'::character varying, 'CAJERO'::character varying, 'CAJAS'::character varying, 'USUARIO'::character varying, 'INVITADO'::character varying, 'GUARDIA'::character varying, 'SUPERVISOR_GUARDIA'::character varying])::text[]))");
    }
};
