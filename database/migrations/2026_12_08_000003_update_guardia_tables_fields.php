<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guardia_vehiculos', function (Blueprint $table) {
            if (!Schema::hasColumn('guardia_vehiculos', 'telefono')) {
                $table->string('telefono', 30)->nullable()->after('propietario_vigente');
            }
            if (!Schema::hasColumn('guardia_vehiculos', 'grado')) {
                $table->string('grado', 80)->nullable()->default('Civil')->after('telefono');
            }
            if (Schema::hasTable('personas')) {
                $table->foreign('persona_id')
                    ->references('id')
                    ->on('personas')
                    ->nullOnDelete();
            }
        });

        Schema::table('guardia_movimientos', function (Blueprint $table) {
            $table->string('placa', 25)->nullable()->change();

            if (!Schema::hasColumn('guardia_movimientos', 'con_vehiculo')) {
                $table->boolean('con_vehiculo')->default(true)->index()->after('usuario_salida_id');
            }
            if (!Schema::hasColumn('guardia_movimientos', 'grado')) {
                $table->string('grado', 80)->nullable()->default('Civil')->after('conductor');
            }
            if (Schema::hasTable('personas')) {
                $table->foreign('persona_id')
                    ->references('id')
                    ->on('personas')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('guardia_movimientos', function (Blueprint $table) {
            if (Schema::hasTable('personas')) {
                $table->dropForeign(['persona_id']);
            }
            $columns = array_values(array_filter([
                Schema::hasColumn('guardia_movimientos', 'con_vehiculo') ? 'con_vehiculo' : null,
                Schema::hasColumn('guardia_movimientos', 'grado') ? 'grado' : null,
            ]));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('guardia_vehiculos', function (Blueprint $table) {
            if (Schema::hasTable('personas')) {
                $table->dropForeign(['persona_id']);
            }
            $columns = array_values(array_filter([
                Schema::hasColumn('guardia_vehiculos', 'telefono') ? 'telefono' : null,
                Schema::hasColumn('guardia_vehiculos', 'grado') ? 'grado' : null,
            ]));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
