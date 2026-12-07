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
            if (!Schema::hasColumn('comprobantes_pago', 'metodo_pago')) {
                $table->string('metodo_pago', 20)->default('EFECTIVO')->after('tipo_comprobante');
            }
        });

        DB::statement("UPDATE comprobantes_pago SET metodo_pago = 'EXONERADO' WHERE total_cobrado = 0");
        DB::statement("ALTER TABLE comprobantes_pago DROP CONSTRAINT IF EXISTS comprobantes_pago_metodo_pago_check");
        DB::statement("ALTER TABLE comprobantes_pago ADD CONSTRAINT comprobantes_pago_metodo_pago_check CHECK (metodo_pago IN ('EFECTIVO', 'QR', 'TRANSFERENCIA', 'EXONERADO'))");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE comprobantes_pago DROP CONSTRAINT IF EXISTS comprobantes_pago_metodo_pago_check");
        Schema::table('comprobantes_pago', function (Blueprint $table) {
            if (Schema::hasColumn('comprobantes_pago', 'metodo_pago')) {
                $table->dropColumn('metodo_pago');
            }
        });
    }
};
