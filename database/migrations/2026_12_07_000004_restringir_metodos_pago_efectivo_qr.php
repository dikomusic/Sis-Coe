<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("UPDATE comprobantes_pago SET metodo_pago = 'QR' WHERE metodo_pago = 'TRANSFERENCIA'");
        DB::statement("ALTER TABLE comprobantes_pago DROP CONSTRAINT IF EXISTS comprobantes_pago_metodo_pago_check");
        DB::statement("ALTER TABLE comprobantes_pago ADD CONSTRAINT comprobantes_pago_metodo_pago_check CHECK (metodo_pago IN ('EFECTIVO', 'QR', 'EXONERADO'))");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE comprobantes_pago DROP CONSTRAINT IF EXISTS comprobantes_pago_metodo_pago_check");
        DB::statement("ALTER TABLE comprobantes_pago ADD CONSTRAINT comprobantes_pago_metodo_pago_check CHECK (metodo_pago IN ('EFECTIVO', 'QR', 'TRANSFERENCIA', 'EXONERADO'))");
    }
};
