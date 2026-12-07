<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // =========================================================================
        // 1. NUEVOS CATÁLOGOS NORMALIZADOS: ambientes y niveles
        // =========================================================================
        Schema::create('ambientes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->integer('capacidad_referencial')->default(20);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('niveles', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 50)->unique();
            $table->timestamps();
        });

        $ambientesBase = [
            ['nombre' => 'PISCINA GRANDE', 'capacidad_referencial' => 12],
            ['nombre' => 'PISCINA PEQUEÑA', 'capacidad_referencial' => 12],
            ['nombre' => 'SALON DE AEROBICOS', 'capacidad_referencial' => 25],
            ['nombre' => 'CANCHA POLIFUNCIONAL', 'capacidad_referencial' => 20],
            ['nombre' => 'SALON JARDIN PARRILLERO', 'capacidad_referencial' => 20],
            ['nombre' => 'COMEDOR HOTEL', 'capacidad_referencial' => 15],
        ];
        foreach ($ambientesBase as $amb) {
            DB::table('ambientes')->insert(array_merge($amb, [
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }

        foreach (['GENERAL', 'INFANTIL', 'JUVENIL', 'ENTRENAMIENTO', 'COLMIL'] as $niv) {
            DB::table('niveles')->insert([
                'nombre' => $niv,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Mejorar catálogos existentes: grados.orden, parentescos.aplica_limite_edad, UNIQUEs
        Schema::table('grados', function (Blueprint $table) {
            if (!Schema::hasColumn('grados', 'orden')) {
                $table->smallInteger('orden')->default(0);
            }
        });

        Schema::table('parentescos', function (Blueprint $table) {
            if (!Schema::hasColumn('parentescos', 'aplica_limite_edad')) {
                $table->boolean('aplica_limite_edad')->default(false);
            }
        });

        DB::statement("UPDATE parentescos SET aplica_limite_edad = true WHERE UPPER(TRIM(nombre)) LIKE 'HIJ%'");

        // =========================================================================
        // 2. NORMALIZAR TABLA personas (MAYÚSCULAS, UNIFICAR SOCIO, UNIQUE CI PARCIAL)
        // =========================================================================
        DB::statement("UPDATE personas SET
            nombres = UPPER(TRIM(nombres)),
            paterno = CASE WHEN paterno IS NOT NULL AND TRIM(paterno) <> '' THEN UPPER(TRIM(paterno)) ELSE NULL END,
            materno = CASE WHEN materno IS NOT NULL AND TRIM(materno) <> '' THEN UPPER(TRIM(materno)) ELSE NULL END,
            ci = CASE
                WHEN ci IS NULL OR TRIM(ci) = '' OR UPPER(TRIM(ci)) IN ('SN', 'S/N', 'S/CI', 'SIN CI', '-', '0', 'N/A') THEN NULL
                ELSE UPPER(TRIM(ci))
            END,
            complemento = CASE WHEN complemento IS NOT NULL AND TRIM(complemento) <> '' THEN UPPER(TRIM(complemento)) ELSE NULL END
        ");
        DB::statement("UPDATE personas SET tipo_persona = 'SOCIO' WHERE UPPER(TRIM(tipo_persona)) = 'SOCIO_TITULAR'");
        DB::statement("UPDATE personas SET tipo_persona = UPPER(TRIM(tipo_persona))");

        DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS personas_ci_unique_not_null ON personas (ci) WHERE ci IS NOT NULL");
        DB::statement("ALTER TABLE personas ADD CONSTRAINT personas_tipo_persona_check CHECK (tipo_persona IN ('SOCIO', 'BENEFICIARIO', 'PARTICULAR', 'INSTRUCTOR'))");

        // =========================================================================
        // 3. NORMALIZAR socios_titulares Y beneficiarios_titulares (HERENCIA 1:1 PURA)
        // =========================================================================
        // Asegurar que todo socio_titular tenga sus datos sincronizados en personas antes de soltar duplicados
        $sociosExistentes = DB::table('socio_titular')->get();
        foreach ($sociosExistentes as $s) {
            if (!$s->persona_id) {
                $personaId = DB::table('personas')->insertGetId([
                    'ci' => !empty($s->ci) ? mb_strtoupper(trim($s->ci), 'UTF-8') : null,
                    'nombres' => mb_strtoupper(trim($s->nombres ?? 'SIN NOMBRE'), 'UTF-8'),
                    'paterno' => !empty($s->paterno) ? mb_strtoupper(trim($s->paterno), 'UTF-8') : null,
                    'materno' => !empty($s->materno) ? mb_strtoupper(trim($s->materno), 'UTF-8') : null,
                    'fecha_nacimiento' => $s->fecha_nacimiento,
                    'tipo_sangre' => $s->tipo_sangre,
                    'telf_cel' => $s->telf_cel,
                    'direccion' => $s->direccion,
                    'foto' => $s->foto,
                    'tipo_persona' => 'SOCIO',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('socio_titular')->where('id_titular', $s->id_titular)->update(['persona_id' => $personaId]);
            } else {
                // Sincronizar campos faltantes en personas
                $p = DB::table('personas')->where('id', $s->persona_id)->first();
                if ($p) {
                    DB::table('personas')->where('id', $p->id)->update([
                        'fecha_nacimiento' => $p->fecha_nacimiento ?? $s->fecha_nacimiento,
                        'tipo_sangre' => $p->tipo_sangre ?? $s->tipo_sangre,
                        'direccion' => $p->direccion ?? $s->direccion,
                        'telf_cel' => $p->telf_cel ?? $s->telf_cel,
                        'foto' => $p->foto ?? $s->foto,
                        'tipo_persona' => 'SOCIO',
                    ]);
                }
            }
        }

        // Quitar FK antigua de beneficiario_titular antes de renombrar PK en socio_titular
        Schema::table('beneficiario_titular', function (Blueprint $table) {
            $table->dropForeign(['id_titular']);
        });

        // Renombrar socio_titular -> socios_titulares y PK id_titular -> id
        Schema::rename('socio_titular', 'socios_titulares');
        DB::statement('ALTER TABLE socios_titulares RENAME COLUMN id_titular TO id');

        Schema::table('socios_titulares', function (Blueprint $table) {
            $table->dropColumn([
                'grado',
                'arma_especialidad',
                'destino',
                'paterno',
                'materno',
                'nombres',
                'ci',
                'fecha_nacimiento',
                'tipo_sangre',
                'direccion',
                'telf_cel',
                'foto',
            ]);
        });

        DB::statement("UPDATE socios_titulares SET estado_socio = 'ACTIVO' WHERE estado_socio IS NULL OR UPPER(TRIM(estado_socio)) NOT IN ('ACTIVO','PASIVO','BAJA','SUSPENDIDO')");
        DB::statement("UPDATE socios_titulares SET estado_socio = UPPER(TRIM(estado_socio))");
        DB::statement("ALTER TABLE socios_titulares ALTER COLUMN persona_id SET NOT NULL");
        DB::statement("ALTER TABLE socios_titulares ADD CONSTRAINT socios_titulares_persona_id_unique UNIQUE (persona_id)");
        DB::statement("ALTER TABLE socios_titulares ADD CONSTRAINT socios_titulares_estado_check CHECK (estado_socio IN ('ACTIVO','PASIVO','BAJA','SUSPENDIDO'))");

        // Renombrar beneficiario_titular -> beneficiarios_titulares y normalizar
        Schema::rename('beneficiario_titular', 'beneficiarios_titulares');
        DB::statement('ALTER TABLE beneficiarios_titulares RENAME COLUMN id_titular TO socio_titular_id');

        Schema::table('beneficiarios_titulares', function (Blueprint $table) {
            $table->dropColumn([
                'parentesco',
                'paterno',
                'materno',
                'nombres',
                'ci',
                'fecha_nacimiento',
                'tipo_sangre',
                'telf_cel',
                'foto',
                'nota',
            ]);
            $table->foreign('socio_titular_id')->references('id')->on('socios_titulares')->cascadeOnDelete();
        });

        DB::statement("ALTER TABLE beneficiarios_titulares ALTER COLUMN persona_id SET NOT NULL");
        DB::statement("ALTER TABLE beneficiarios_titulares ADD CONSTRAINT beneficiarios_titulares_persona_id_unique UNIQUE (persona_id)");
        DB::statement("ALTER TABLE beneficiarios_titulares ADD CONSTRAINT beneficiarios_estado_check CHECK (estado_beneficiario IN ('ACTIVO','BAJA','SUSPENDIDO'))");
        DB::statement("ALTER TABLE beneficiarios_titulares ADD CONSTRAINT beneficiarios_estado_titular_check CHECK (estado_por_titular IN ('ACTIVO','BAJA','SUSPENDIDO'))");

        // =========================================================================
        // 4. NORMALIZAR credenciales Y documentos_respaldo (FK REAL persona_id)
        // =========================================================================
        DB::statement("ALTER TABLE credenciales DROP CONSTRAINT IF EXISTS credenciales_estado_check");
        DB::statement("ALTER TABLE credenciales DROP CONSTRAINT IF EXISTS credenciales_estado_credencial_check");

        Schema::table('credenciales', function (Blueprint $table) {
            $table->dropColumn(['entidad_type', 'entidad_id']);
            $table->foreignId('persona_id')->after('id')->constrained('personas')->cascadeOnDelete();
        });
        DB::statement('ALTER TABLE credenciales RENAME COLUMN estado_credencial TO motivo_estado');
        DB::statement("ALTER TABLE credenciales ALTER COLUMN estado SET DEFAULT 'ACTIVO'");
        DB::statement("ALTER TABLE credenciales ADD CONSTRAINT credenciales_estado_check CHECK (estado IN ('ACTIVO', 'INACTIVO'))");
        DB::statement("ALTER TABLE credenciales ADD CONSTRAINT credenciales_motivo_estado_check CHECK (motivo_estado IN ('AFILIACION', 'RENOVACION_POR_PERDIDA', 'RENOVACION_POR_CADUCIDAD', 'BAJA_POR_PERDIDA', 'BAJA_POR_MAYORIA_EDAD', 'BAJA_POR_DIVORCIO', 'BAJA_POR_CADUCIDAD'))");
        DB::statement("ALTER TABLE credenciales ADD CONSTRAINT credenciales_fechas_check CHECK (fecha_vencimiento >= fecha_emision)");

        DB::statement("ALTER TABLE documentos_respaldo DROP CONSTRAINT IF EXISTS documentos_respaldo_tipo_documento_check");
        Schema::table('documentos_respaldo', function (Blueprint $table) {
            $table->dropColumn(['documentable_type', 'documentable_id']);
            $table->foreignId('persona_id')->after('id')->constrained('personas')->cascadeOnDelete();
            $table->foreign('creado_por')->references('id')->on('users')->nullOnDelete();
        });
        DB::statement("ALTER TABLE documentos_respaldo ADD CONSTRAINT documentos_respaldo_tipo_documento_check CHECK (tipo_documento IN ('COSSMIL', 'CI_FRONTAL', 'CI_POSTERIOR', 'CERTIFICADO_NACIMIENTO', 'CERTIFICADO_MATRIMONIO', 'CERTIFICADO_DIVORCIO', 'CERTIFICADO_DEFUNCION', 'BOLETA_PAGO', 'RESOLUCION_BAJA', 'OTRO'))");

        // =========================================================================
        // 5. NORMALIZAR horarios_cursos -> horario_dias, horario_instructores, ambientes, niveles
        // =========================================================================
        Schema::create('horario_dias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('horario_curso_id')->constrained('horarios_cursos')->cascadeOnDelete();
            $table->smallInteger('dia_semana'); // 1=Lun .. 7=Dom
            $table->unique(['horario_curso_id', 'dia_semana']);
        });
        DB::statement("ALTER TABLE horario_dias ADD CONSTRAINT horario_dias_dia_semana_check CHECK (dia_semana BETWEEN 1 AND 7)");

        Schema::create('horario_instructores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('horario_curso_id')->constrained('horarios_cursos')->cascadeOnDelete();
            $table->foreignId('instructor_id')->constrained('instructores')->restrictOnDelete();
            $table->string('rol', 20)->default('TITULAR');
            $table->timestamps();
            $table->unique(['horario_curso_id', 'instructor_id']);
        });
        DB::statement("ALTER TABLE horario_instructores ADD CONSTRAINT horario_instructores_rol_check CHECK (rol IN ('TITULAR', 'APOYO'))");

        Schema::table('horarios_cursos', function (Blueprint $table) {
            $table->foreignId('ambiente_id')->nullable()->after('disciplina_id')->constrained('ambientes')->nullOnDelete();
            $table->foreignId('nivel_id')->nullable()->after('ambiente_id')->constrained('niveles')->nullOnDelete();
        });
        DB::statement('ALTER TABLE horarios_cursos RENAME COLUMN dias TO dias_resumen');

        // Migrar datos de los 173 horarios_cursos a ambiente_id, nivel_id, horario_dias y horario_instructores
        $ambMap = DB::table('ambientes')->pluck('id', 'nombre')->toArray();
        $nivMap = DB::table('niveles')->pluck('id', 'nombre')->toArray();
        $discMap = DB::table('disciplinas')->pluck('nombre', 'id')->toArray();

        $horariosRows = DB::table('horarios_cursos')->get();
        foreach ($horariosRows as $h) {
            $discNom = strtoupper((string) ($discMap[$h->disciplina_id] ?? ''));
            $diasTxt = strtoupper((string) ($h->dias_resumen ?? ''));

            // Determinar ambiente_id
            $ambNombre = match (true) {
                $discNom === 'NATACION NIÑOS' => 'PISCINA PEQUEÑA',
                in_array($discNom, ['NATACION', 'PREPARACION COLMIL']) => 'PISCINA GRANDE',
                in_array($discNom, ['BAILE FITNESS', 'BALLET', 'TAEKWONDO']) => 'SALON DE AEROBICOS',
                in_array($discNom, ['BASQUETBALL', 'VOLEIBOL', 'FUTSAL']) => 'CANCHA POLIFUNCIONAL',
                $discNom === 'YOGA' => 'SALON JARDIN PARRILLERO',
                $discNom === 'AJEDREZ' => 'COMEDOR HOTEL',
                default => null,
            };

            // Determinar nivel_id
            $nivNombre = 'GENERAL';
            if ($discNom === 'PREPARACION COLMIL') {
                $nivNombre = 'COLMIL';
            } elseif (str_contains($diasTxt, 'INFANTIL') || $discNom === 'NATACION NIÑOS' || $discNom === 'BALLET') {
                $nivNombre = 'INFANTIL';
            } elseif (str_contains($diasTxt, 'JUVENIL')) {
                $nivNombre = 'JUVENIL';
            } elseif (str_contains($diasTxt, 'ENTRENAMIENTO')) {
                $nivNombre = 'ENTRENAMIENTO';
            }

            DB::table('horarios_cursos')->where('id', $h->id)->update([
                'ambiente_id' => $ambNombre ? ($ambMap[$ambNombre] ?? null) : null,
                'nivel_id' => $nivMap[$nivNombre] ?? null,
            ]);

            // Poblar horario_dias (1=Lun .. 7=Dom)
            $diasNums = [];
            if (str_contains($diasTxt, 'LUNES A VIERNES')) {
                $diasNums = [1, 2, 3, 4, 5];
            } elseif (str_contains($diasTxt, 'MARTES A VIERNES')) {
                $diasNums = [2, 3, 4, 5];
            } elseif (str_contains($diasTxt, 'LUN, MIE Y VIE') || str_contains($diasTxt, 'LUNES, MIERCOLES Y VIERNES')) {
                $diasNums = [1, 3, 5];
            } elseif (str_contains($diasTxt, 'MAR Y JUE') || str_contains($diasTxt, 'MARTES Y JUEVES')) {
                $diasNums = [2, 4];
            } elseif (str_contains($diasTxt, 'MIERCOLES Y VIERNES') || str_contains($diasTxt, 'MI&VI')) {
                $diasNums = [3, 5];
            } elseif (str_contains($diasTxt, 'SABADOS Y DOMINGOS') || str_contains($diasTxt, 'SAB Y DOM')) {
                $diasNums = [6, 7];
            } else {
                if (str_contains($diasTxt, 'LUN')) $diasNums[] = 1;
                if (str_contains($diasTxt, 'MAR')) $diasNums[] = 2;
                if (str_contains($diasTxt, 'MIE') || str_contains($diasTxt, 'MIÉ')) $diasNums[] = 3;
                if (str_contains($diasTxt, 'JUE')) $diasNums[] = 4;
                if (str_contains($diasTxt, 'VIE')) $diasNums[] = 5;
                if (str_contains($diasTxt, 'SAB') || str_contains($diasTxt, 'SÁB')) $diasNums[] = 6;
                if (str_contains($diasTxt, 'DOM')) $diasNums[] = 7;
            }
            if (empty($diasNums)) {
                $diasNums = [1, 2, 3, 4, 5];
            }
            foreach (array_unique($diasNums) as $dNum) {
                DB::table('horario_dias')->insertOrIgnore([
                    'horario_curso_id' => $h->id,
                    'dia_semana' => $dNum,
                ]);
            }

            // Poblar horario_instructores (TITULAR + APOYO)
            if ($h->instructor_id) {
                DB::table('horario_instructores')->insertOrIgnore([
                    'horario_curso_id' => $h->id,
                    'instructor_id' => $h->instructor_id,
                    'rol' => 'TITULAR',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            if ($h->co_instructor_id && $h->co_instructor_id !== $h->instructor_id) {
                DB::table('horario_instructores')->insertOrIgnore([
                    'horario_curso_id' => $h->id,
                    'instructor_id' => $h->co_instructor_id,
                    'rol' => 'APOYO',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Eliminar columnas reemplazadas por tablas puente (modalidad_id, instructor_id, co_instructor_id)
        Schema::table('horarios_cursos', function (Blueprint $table) {
            $table->dropForeign(['modalidad_id']);
            $table->dropForeign(['instructor_id']);
            $table->dropForeign(['co_instructor_id']);
            $table->dropColumn(['modalidad_id', 'instructor_id', 'co_instructor_id']);
        });

        DB::statement("ALTER TABLE horarios_cursos ADD CONSTRAINT horarios_cursos_horas_check CHECK (hora_fin > hora_inicio)");
        DB::statement("ALTER TABLE horarios_cursos ADD CONSTRAINT horarios_cursos_capacidad_check CHECK (capacidad_maxima > 0)");
        DB::statement("ALTER TABLE horarios_cursos ADD CONSTRAINT horarios_cursos_temporada_check CHECK (temporada IN ('REGULAR', 'VACACIONES', 'LEGACY'))");

        // Modalidades y Tarifas
        Schema::table('modalidades', function (Blueprint $table) {
            if (!Schema::hasColumn('modalidades', 'es_fin_de_semana')) {
                $table->boolean('es_fin_de_semana')->default(false);
            }
        });
        DB::statement("UPDATE modalidades SET es_fin_de_semana = true WHERE UPPER(nombre) LIKE '%SAB%' OR UPPER(nombre) LIKE '%DOM%'");
        DB::statement("ALTER TABLE tarifas ADD CONSTRAINT tarifas_precio_check CHECK (precio >= 0)");
        DB::statement("ALTER TABLE tarifas ADD CONSTRAINT tarifas_tipo_persona_check CHECK (tipo_persona IN ('SOCIO', 'BENEFICIARIO', 'PARTICULAR'))");

        // =========================================================================
        // 6. NORMALIZAR FACTURACIÓN 1:N -> comprobantes_pago + comprobante_detalles
        // =========================================================================
        Schema::create('comprobantes_pago', function (Blueprint $table) {
            $table->id();
            $table->string('numero_factura', 50)->index();
            $table->string('tipo_comprobante', 30)->default('FACTURA_EXTERNA');
            $table->timestamp('fecha_pago')->useCurrent();
            $table->decimal('subtotal_base', 10, 2)->default(0);
            $table->decimal('total_descuento', 10, 2)->default(0);
            $table->decimal('total_cobrado', 10, 2)->default(0);
            $table->foreignId('cajero_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('observacion')->nullable();
            $table->timestamps();
        });
        DB::statement("ALTER TABLE comprobantes_pago ADD CONSTRAINT comprobantes_tipo_check CHECK (tipo_comprobante IN ('FACTURA_EXTERNA', 'RECIBO_INTERNO', 'EXONERADO'))");
        DB::statement("ALTER TABLE comprobantes_pago ADD CONSTRAINT comprobantes_montos_check CHECK (subtotal_base >= 0 AND total_descuento >= 0 AND total_cobrado >= 0)");

        Schema::create('comprobante_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comprobante_id')->constrained('comprobantes_pago')->cascadeOnDelete();
            $table->foreignId('inscripcion_id')->unique()->constrained('inscripciones')->cascadeOnDelete();
            $table->decimal('importe_base', 10, 2)->default(0);
            $table->decimal('porcentaje_descuento', 5, 2)->default(0);
            $table->decimal('monto_descuento', 10, 2)->default(0);
            $table->decimal('importe_final', 10, 2)->default(0);
            $table->string('tipo_beneficio', 40)->default('NINGUNO');
            $table->text('motivo_descuento')->nullable();
            $table->string('autorizacion_descuento', 150)->nullable();
            $table->timestamps();
        });
        DB::statement("ALTER TABLE comprobante_detalles ADD CONSTRAINT comprobante_detalles_montos_check CHECK (importe_base >= 0 AND monto_descuento >= 0 AND importe_final >= 0 AND porcentaje_descuento BETWEEN 0 AND 100)");

        // Migrar todos los 2,284 pagos_facturas agrupando facturas repetidas en el mismo día en 1 cabecera
        $pagosAntiguos = DB::table('pagos_facturas')->orderBy('id')->get();
        $totalOriginal = 0.0;
        $grupos = [];

        foreach ($pagosAntiguos as $pf) {
            $totalOriginal += (float) $pf->importe_final;
            $numFac = trim((string) $pf->numero_factura);
            $diaPago = substr((string) ($pf->fecha_pago ?? $pf->created_at ?? now()), 0, 10);
            $claveGrupo = $numFac . '|' . $diaPago;
            $grupos[$claveGrupo][] = $pf;
        }

        foreach ($grupos as $grupo) {
            $primero = $grupo[0];
            $subtotal = 0.0;
            $descuento = 0.0;
            $final = 0.0;

            foreach ($grupo as $item) {
                $subtotal += (float) $item->importe_base;
                $descuento += (float) $item->monto_descuento;
                $final += (float) $item->importe_final;
            }

            $numFac = trim((string) $primero->numero_factura);
            $tipoComp = $final == 0.0
                ? 'EXONERADO'
                : (str_starts_with(strtoupper($numFac), 'REC-') ? 'RECIBO_INTERNO' : 'FACTURA_EXTERNA');

            $comprobanteId = DB::table('comprobantes_pago')->insertGetId([
                'numero_factura' => $numFac,
                'tipo_comprobante' => $tipoComp,
                'fecha_pago' => $primero->fecha_pago ?? $primero->created_at ?? now(),
                'subtotal_base' => round($subtotal, 2),
                'total_descuento' => round($descuento, 2),
                'total_cobrado' => round($final, 2),
                'cajero_id' => $primero->cajero_id,
                'created_at' => $primero->created_at ?? now(),
                'updated_at' => $primero->updated_at ?? now(),
            ]);

            foreach ($grupo as $item) {
                DB::table('comprobante_detalles')->insert([
                    'comprobante_id' => $comprobanteId,
                    'inscripcion_id' => $item->inscripcion_id,
                    'importe_base' => $item->importe_base,
                    'porcentaje_descuento' => $item->porcentaje_descuento,
                    'monto_descuento' => $item->monto_descuento,
                    'importe_final' => $item->importe_final,
                    'tipo_beneficio' => $item->tipo_beneficio ?? 'NINGUNO',
                    'motivo_descuento' => $item->motivo_descuento,
                    'autorizacion_descuento' => $item->autorizacion_descuento,
                    'created_at' => $item->created_at ?? now(),
                    'updated_at' => $item->updated_at ?? now(),
                ]);
            }
        }

        // Validación estricta de paridad contable antes de eliminar pagos_facturas
        $countNuevo = DB::table('comprobante_detalles')->count();
        $totalNuevo = (float) DB::table('comprobante_detalles')->sum('importe_final');
        if ($countNuevo !== $pagosAntiguos->count() || abs($totalNuevo - $totalOriginal) > 0.01) {
            throw new RuntimeException("Error de paridad al migrar pagos_facturas: orig={$pagosAntiguos->count()}/{$totalOriginal}, nuevo={$countNuevo}/{$totalNuevo}");
        }

        Schema::dropIfExists('pagos_facturas');

        // =========================================================================
        // 7. HIGIENE DE ESTADOS Y CHECK CONSTRAINTS RESTANTES
        // =========================================================================
        // Caducar las 889 inscripciones históricas vencidas
        DB::statement("UPDATE inscripciones SET estado = 'FINALIZADA' WHERE estado = 'ACTIVA' AND fecha_fin < CURRENT_DATE");
        DB::statement("ALTER TABLE inscripciones ADD CONSTRAINT inscripciones_estado_check CHECK (estado IN ('ACTIVA', 'FINALIZADA', 'ANULADA', 'REPROGRAMADA'))");
        DB::statement("ALTER TABLE inscripciones ADD CONSTRAINT inscripciones_fechas_check CHECK (fecha_fin >= fecha_inicio)");

        // Unificar tarjetas_inscripcion (HABILITADA -> ACTIVA; vencidas -> VENCIDA)
        DB::statement("UPDATE tarjetas_inscripcion SET estado = 'ACTIVA' WHERE estado = 'HABILITADA'");
        DB::statement("UPDATE tarjetas_inscripcion SET estado = 'VENCIDA' WHERE estado = 'ACTIVA' AND fecha_vencimiento < CURRENT_DATE");
        DB::statement("UPDATE tarjetas_inscripcion SET asistencias_permitidas = 12 WHERE asistencias_permitidas <= 0");
        DB::statement("ALTER TABLE tarjetas_inscripcion ALTER COLUMN estado SET DEFAULT 'ACTIVA'");
        DB::statement("ALTER TABLE tarjetas_inscripcion ADD CONSTRAINT tarjetas_estado_check CHECK (estado IN ('ACTIVA', 'VENCIDA', 'ANULADA', 'REEMPLAZADA'))");
        DB::statement("ALTER TABLE tarjetas_inscripcion ADD CONSTRAINT tarjetas_asistencias_check CHECK (asistencias_permitidas > 0 AND asistencias_utilizadas >= 0)");

        // Particulares, instructores y reprogramaciones
        DB::statement("ALTER TABLE particulares ADD CONSTRAINT particulares_estado_check CHECK (estado IN ('ACTIVO', 'INACTIVO'))");
        DB::statement("ALTER TABLE instructores ADD CONSTRAINT instructores_estado_check CHECK (estado IN ('ACTIVO', 'INACTIVO'))");
        DB::statement("ALTER TABLE reprogramaciones ADD CONSTRAINT reprogramaciones_fechas_check CHECK (nueva_fecha_vencimiento >= fecha_anterior_vencimiento)");
        DB::statement("ALTER TABLE reprogramaciones ADD CONSTRAINT reprogramaciones_clases_check CHECK (clases_reprogramadas >= 0)");
    }

    public function down(): void
    {
        // La reversión completa en producción se realiza restaurando el respaldo siscoe_ldb_backup.sql
        throw new RuntimeException('Migración de reingeniería LDB->NDB: restaurar desde respaldo SQL para rollback seguro.');
    }
};
