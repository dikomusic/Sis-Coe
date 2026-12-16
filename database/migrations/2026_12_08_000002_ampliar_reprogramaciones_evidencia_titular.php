<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reprogramaciones', function (Blueprint $table) {
            if (!Schema::hasColumn('reprogramaciones', 'tipo_reprogramacion')) {
                $table->string('tipo_reprogramacion', 30)->default('EXTENSION_FECHA')->after('inscripcion_id');
            }
            if (!Schema::hasColumn('reprogramaciones', 'evidencia_archivo')) {
                $table->string('evidencia_archivo', 255)->nullable()->after('hoja_ruta');
            }
            if (!Schema::hasColumn('reprogramaciones', 'persona_anterior_id')) {
                $table->foreignId('persona_anterior_id')->nullable()->after('evidencia_archivo')->constrained('personas')->nullOnDelete();
            }
            if (!Schema::hasColumn('reprogramaciones', 'persona_nueva_id')) {
                $table->foreignId('persona_nueva_id')->nullable()->after('persona_anterior_id')->constrained('personas')->nullOnDelete();
            }
            if (!Schema::hasColumn('reprogramaciones', 'horario_anterior_id')) {
                $table->foreignId('horario_anterior_id')->nullable()->after('persona_nueva_id')->constrained('horarios_cursos')->nullOnDelete();
            }
            if (!Schema::hasColumn('reprogramaciones', 'horario_nuevo_id')) {
                $table->foreignId('horario_nuevo_id')->nullable()->after('horario_anterior_id')->constrained('horarios_cursos')->nullOnDelete();
            }
        });

        DB::statement("ALTER TABLE reprogramaciones DROP CONSTRAINT IF EXISTS reprogramaciones_tipo_check");
        DB::statement("ALTER TABLE reprogramaciones ADD CONSTRAINT reprogramaciones_tipo_check CHECK (tipo_reprogramacion IN ('EXTENSION_FECHA', 'CAMBIO_TITULAR_HORARIO'))");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE reprogramaciones DROP CONSTRAINT IF EXISTS reprogramaciones_tipo_check");
        Schema::table('reprogramaciones', function (Blueprint $table) {
            foreach (['persona_anterior_id', 'persona_nueva_id', 'horario_anterior_id', 'horario_nuevo_id'] as $fk) {
                if (Schema::hasColumn('reprogramaciones', $fk)) {
                    $table->dropForeign([$fk]);
                }
            }
            $cols = array_filter(
                ['tipo_reprogramacion', 'evidencia_archivo', 'persona_anterior_id', 'persona_nueva_id', 'horario_anterior_id', 'horario_nuevo_id'],
                fn($c) => Schema::hasColumn('reprogramaciones', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
