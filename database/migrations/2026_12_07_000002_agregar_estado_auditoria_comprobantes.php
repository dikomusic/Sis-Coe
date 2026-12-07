<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comprobantes_pago', function (Blueprint $table) {
            if (!Schema::hasColumn('comprobantes_pago', 'estado')) {
                $table->string('estado', 20)->default('EMITIDO')->after('metodo_pago');
            }
            if (!Schema::hasColumn('comprobantes_pago', 'motivo_anulacion')) {
                $table->string('motivo_anulacion', 255)->nullable()->after('observacion');
            }
            if (!Schema::hasColumn('comprobantes_pago', 'anulado_por')) {
                $table->foreignId('anulado_por')->nullable()->after('motivo_anulacion')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('comprobantes_pago', 'anulado_en')) {
                $table->timestamp('anulado_en')->nullable()->after('anulado_por');
            }
        });

        DB::statement("ALTER TABLE comprobantes_pago DROP CONSTRAINT IF EXISTS comprobantes_pago_estado_check");
        DB::statement("ALTER TABLE comprobantes_pago ADD CONSTRAINT comprobantes_pago_estado_check CHECK (estado IN ('EMITIDO', 'ANULADO'))");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE comprobantes_pago DROP CONSTRAINT IF EXISTS comprobantes_pago_estado_check");
        Schema::table('comprobantes_pago', function (Blueprint $table) {
            if (Schema::hasColumn('comprobantes_pago', 'anulado_por')) {
                $table->dropForeign(['anulado_por']);
            }
            $cols = array_filter(
                ['estado', 'motivo_anulacion', 'anulado_por', 'anulado_en'],
                fn($c) => Schema::hasColumn('comprobantes_pago', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
