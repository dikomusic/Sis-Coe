<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Elimina la columna metodo_pago (EFECTIVO / QR) de comprobantes_pago
     * según aprobación de Cajas COE (la modalidad de pago se gestiona en facturación externa).
     */
    public function up(): void
    {
        if (Schema::hasColumn('comprobantes_pago', 'metodo_pago')) {
            Schema::table('comprobantes_pago', function (Blueprint $table) {
                $table->dropColumn('metodo_pago');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('comprobantes_pago', 'metodo_pago')) {
            Schema::table('comprobantes_pago', function (Blueprint $table) {
                $table->string('metodo_pago', 30)->default('EFECTIVO')->after('tipo_comprobante');
            });
        }
    }
};
