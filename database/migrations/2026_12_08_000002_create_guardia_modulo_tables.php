<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guardia_vehiculos', function (Blueprint $table) {
            $table->id();
            $table->string('placa', 25)->unique();
            $table->string('tipo', 40);
            $table->string('marca', 80);
            $table->string('modelo', 80);
            $table->string('color', 50);
            $table->string('propietario_vigente', 150);
            $table->unsignedBigInteger('persona_id')->nullable()->index();
            $table->jsonb('conductores_autorizados')->default('[]');
            $table->jsonb('historial_propietarios')->default('[]');
            $table->jsonb('historial_conductores')->default('[]');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('guardia_movimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehiculo_id')->nullable()->constrained('guardia_vehiculos')->nullOnDelete();
            $table->unsignedBigInteger('persona_id')->nullable()->index();
            $table->foreignId('usuario_ingreso_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('usuario_salida_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('placa', 25)->index();
            $table->string('conductor', 150);
            $table->string('categoria', 50)->index();
            $table->string('tipo_vehiculo', 40);
            $table->string('destino', 150);
            $table->string('telefono', 30)->nullable();
            $table->string('carnet_ci', 30)->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamp('fecha_ingreso')->index();
            $table->timestamp('fecha_salida')->nullable()->index();
            $table->string('duracion_texto', 40)->nullable();
            $table->string('estado', 20)->default('DENTRO')->index();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE guardia_movimientos ADD CONSTRAINT guardia_movimientos_estado_check CHECK (estado IN ('DENTRO', 'SALIO'))");

        Schema::create('guardia_novedades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipo', 50)->index();
            $table->text('descripcion');
            $table->string('responsable', 120)->index();
            $table->string('vehiculo_placa', 25)->nullable();
            $table->text('observaciones_adicionales')->nullable();
            $table->timestamp('fecha_registro')->index();
            $table->timestamps();
        });

        Schema::create('guardia_turnos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->string('nombre', 50);
            $table->string('horario', 30);
            $table->string('guardia_asignado', 120)->default('Por asignar');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('orden')->default(1);
            $table->timestamps();
        });

        Schema::create('guardia_relevos', function (Blueprint $table) {
            $table->id();
            $table->string('guardia_saliente', 120);
            $table->string('guardia_entrante', 120);
            $table->text('observaciones')->nullable();
            $table->text('novedades_importantes')->nullable();
            $table->timestamp('fecha_entrega')->nullable();
            $table->timestamp('fecha_recepcion')->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('guardia_informes_turnos', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 40)->unique();
            $table->date('fecha_cierre')->index();
            $table->string('turno', 50)->index();
            $table->string('horario_texto', 100);
            $table->string('guardia_saliente', 120);
            $table->string('guardia_entrante', 120);
            $table->string('hora_cierre', 10);
            $table->string('generado_en', 60);
            $table->string('estado_documento', 60)->default('Cerrado – Documento definitivo');
            $table->string('estado_notificacion', 20)->default('Pendiente');
            $table->string('destinatario', 120)->default('guardias@coe.bo');
            $table->boolean('whatsapp_enviado')->default(false);
            $table->string('huella_digital', 64);
            $table->text('observaciones')->nullable();
            $table->text('novedades_importantes')->nullable();
            $table->jsonb('ingresos_snapshot')->default('[]');
            $table->jsonb('salidas_snapshot')->default('[]');
            $table->jsonb('vehiculos_dentro_snapshot')->default('[]');
            $table->jsonb('novedades_snapshot')->default('[]');
            $table->string('rectifica_numero', 40)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE guardia_informes_turnos ADD CONSTRAINT guardia_informes_notificacion_check CHECK (estado_notificacion IN ('Pendiente', 'Enviado', 'Fallido'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('guardia_informes_turnos');
        Schema::dropIfExists('guardia_relevos');
        Schema::dropIfExists('guardia_turnos');
        Schema::dropIfExists('guardia_novedades');
        Schema::dropIfExists('guardia_movimientos');
        Schema::dropIfExists('guardia_vehiculos');
    }
};
