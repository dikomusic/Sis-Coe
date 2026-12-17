<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabla normalizada para configurar el Ciclo Oficial de 4 Semanas de Piscina COE.
     * Todo alumno de piscina (4, 8, 12 o 16 clases) vence al finalizar el ciclo activo configurado.
     */
    public function up(): void
    {
        if (!Schema::hasTable('ciclos_piscina')) {
            Schema::create('ciclos_piscina', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 100);
                $table->date('fecha_inicio');
                $table->date('fecha_fin');
                $table->boolean('activo')->default(false)->index();
                $table->string('observacion', 255)->nullable();
                $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            // Ciclo inicial activo (4 semanas: primer martes del mes actual -> sábado de la 4ta semana, +25 días)
            $inicio = now()->startOfMonth();
            while ((int) $inicio->dayOfWeek !== 2) { // 2 = Martes
                $inicio->addDay();
            }
            $fin = $inicio->copy()->addDays(25); // Ej: Mar 01/12 -> Sáb 26/12 (4 semanas exactas)
            $meses = [
                1 => 'ENERO', 2 => 'FEBRERO', 3 => 'MARZO', 4 => 'ABRIL',
                5 => 'MAYO', 6 => 'JUNIO', 7 => 'JULIO', 8 => 'AGOSTO',
                9 => 'SEPTIEMBRE', 10 => 'OCTUBRE', 11 => 'NOVIEMBRE', 12 => 'DICIEMBRE',
            ];
            $nombreCiclo = 'CICLO ' . ($meses[(int) $inicio->month] ?? 'PISCINA') . ' ' . $inicio->year;

            DB::table('ciclos_piscina')->insert([
                'nombre'       => $nombreCiclo,
                'fecha_inicio' => $inicio->toDateString(),
                'fecha_fin'    => $fin->toDateString(),
                'activo'       => true,
                'observacion'  => 'Ciclo oficial de 4 semanas de piscina (4, 8, 12 y 16 clases).',
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ciclos_piscina');
    }
};
