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
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_rol_check CHECK ((rol)::text = ANY ((ARRAY['ADMIN'::character varying, 'CAJERO'::character varying, 'CAJAS'::character varying, 'USUARIO'::character varying, 'INVITADO'::character varying, 'GUARDIA'::character varying, 'SUPERVISOR_GUARDIA'::character varying, 'GUARDIA_SALONERO'::character varying, 'SECRETARIA'::character varying])::text[]))");

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'acceso_hasta')) {
                $table->timestamp('acceso_hasta')->nullable()->after('rol')->index();
            }
        });

        if (!Schema::hasTable('guardia_cronogramas_eventos')) {
            Schema::create('guardia_cronogramas_eventos', function (Blueprint $table) {
                $table->id();
                $table->date('fecha')->unique();
                $table->jsonb('salones')->default('[]');
                $table->jsonb('otras_areas')->default('[]');
                $table->text('observaciones')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('guardia_cronogramas_eventos');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'acceso_hasta')) {
                $table->dropColumn('acceso_hasta');
            }
        });

        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_rol_check');
        DB::statement("UPDATE users SET rol = 'USUARIO' WHERE rol = 'SECRETARIA'");
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_rol_check CHECK ((rol)::text = ANY ((ARRAY['ADMIN'::character varying, 'CAJERO'::character varying, 'CAJAS'::character varying, 'USUARIO'::character varying, 'INVITADO'::character varying, 'GUARDIA'::character varying, 'SUPERVISOR_GUARDIA'::character varying, 'GUARDIA_SALONERO'::character varying])::text[]))");
    }
};
