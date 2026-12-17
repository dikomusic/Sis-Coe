<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class MigrarSiscoe extends Command
{
    protected $signature = 'siscoe:migrar
        {--dry-run : Simula todo y no guarda nada}
        {--borrar-socios= : IDs de socios DE PRUEBA a borrar antes de migrar, ej: 3,4}';

    protected $description = 'Migra socios y beneficiarios de la base antigua (conexion legacy) a Postgres';

    // Valor viejo => valor nuevo. Si aparece un estado desconocido, agregalo aqui.
    private array $estadosSocio = [
        'HABILITADO' => 'ACTIVO', 'HABITITADO' => 'ACTIVO', 'INACTIVO' => 'BAJA', 'INHABILITADO' => 'SUSPENDIDO', 'INHABITITADO' => 'SUSPENDIDO', '0' => 'SUSPENDIDO',
        '' => 'ACTIVO', '1' => 'ACTIVO',
        'ACTIVO' => 'ACTIVO', 'PASIVO' => 'PASIVO', 'BAJA' => 'BAJA', 'SUSPENDIDO' => 'SUSPENDIDO',
    ];

    private array $estadosBeneficiario = [
        'INACTIVO' => 'BAJA', 'OBSERVADO' => 'SUSPENDIDO',
        '' => 'ACTIVO', '1' => 'ACTIVO',
        'ACTIVO' => 'ACTIVO', 'BAJA' => 'BAJA', 'SUSPENDIDO' => 'SUSPENDIDO',
    ];

    private array $desconocidos = [];
    private array $reporte = [];
    private array $catalogos = [];
    private array $conteo = [];

    public function handle(): int
    {
        $legacy = DB::connection('legacy');
        $dry = (bool) $this->option('dry-run');

        DB::beginTransaction();

        try {
            if (!Schema::hasTable('migracion_siscoe')) {
                Schema::create('migracion_siscoe', function (Blueprint $t) {
                    $t->id();
                    $t->string('tipo', 20);
                    $t->unsignedBigInteger('legacy_id');
                    $t->unsignedBigInteger('nuevo_id');
                    $t->jsonb('original');
                    $t->unique(['tipo', 'legacy_id']);
                });
            }

            $this->borrarPruebas();

            $hechosS = DB::table('migracion_siscoe')->where('tipo', 'socio')->pluck('nuevo_id', 'legacy_id')->all();
            $hechosB = DB::table('migracion_siscoe')->where('tipo', 'beneficiario')->pluck('nuevo_id', 'legacy_id')->all();

            $this->info('Migrando socios...');
            $bar = $this->output->createProgressBar($legacy->table('socio_titular')->count());
            foreach ($legacy->table('socio_titular')->lazyById(500, 'id_titular') as $s) {
                $bar->advance();
                if (isset($hechosS[$s->id_titular])) {
                    $this->contar('socios ya migrados antes');
                    continue;
                }
                $id = $this->migrarSocio($s);
                if ($id) {
                    $hechosS[$s->id_titular] = $id;
                }
            }
            $bar->finish();
            $this->newLine(2);

            $this->info('Migrando beneficiarios...');
            $bar = $this->output->createProgressBar($legacy->table('beneficiario_titular')->count());
            foreach ($legacy->table('beneficiario_titular')->lazyById(500) as $b) {
                $bar->advance();
                if (isset($hechosB[$b->id])) {
                    $this->contar('beneficiarios ya migrados antes');
                    continue;
                }
                if (!isset($hechosS[$b->id_titular])) {
                    $this->contar('beneficiarios con ERROR');
                    $this->reporte[] = ['ERROR', 'beneficiario', $b->id, "Su titular {$b->id_titular} no se migro"];
                    continue;
                }
                $this->migrarBeneficiario($b, $hechosS[$b->id_titular]);
            }
            $bar->finish();
            $this->newLine(2);

            $archivo = $this->guardarReporte();

            $this->table(['Resultado', 'Cantidad'], collect($this->conteo)->map(fn ($n, $k) => [$k, $n])->values()->all());

            foreach ($this->reporte as $r) {
                if ($r[0] === 'ERROR') {
                    $this->error("Primer error ({$r[1]} {$r[2]}): {$r[3]}");
                    break;
                }
            }

            foreach ($this->desconocidos as $campo => $valores) {
                foreach ($valores as $valor => $n) {
                    $this->warn("Estado desconocido en {$campo}: '{$valor}' ({$n} registros)");
                }
            }
            $this->line("Reporte detallado: {$archivo}");

            if ($dry) {
                DB::rollBack();
                $this->warn('SIMULACION: no se guardo nada.');
                return self::SUCCESS;
            }

            if ($this->desconocidos) {
                DB::rollBack();
                $this->error('No se guardo nada: primero hay que definir los estados desconocidos de arriba.');
                return self::FAILURE;
            }

            DB::commit();
            $this->info('Migracion guardada.');
            return self::SUCCESS;
        } catch (Throwable $e) {
            DB::rollBack();
            $this->error('Fallo, no se guardo nada: ' . $e->getMessage());
            return self::FAILURE;
        }
    }

    private function borrarPruebas(): void
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $this->option('borrar-socios'))));
        if (!$ids) {
            return;
        }
        if (DB::table('migracion_siscoe')->where('tipo', 'socio')->whereIn('nuevo_id', $ids)->exists()) {
            throw new RuntimeException('Alguno de esos IDs es un socio ya migrado. No lo voy a borrar.');
        }
        $personas = DB::table('socios_titulares')->whereIn('id', $ids)->pluck('persona_id')
            ->merge(DB::table('beneficiarios_titulares')->whereIn('socio_titular_id', $ids)->pluck('persona_id'))
            ->all();

        DB::table('beneficiarios_titulares')->whereIn('socio_titular_id', $ids)->delete();
        $n = DB::table('socios_titulares')->whereIn('id', $ids)->delete();
        DB::table('personas')->whereIn('id', $personas)->delete();
        $this->conteo['socios de prueba borrados'] = $n;
    }

    private function migrarSocio(object $s): ?int
    {
        $estado = $this->estado($s->estado_socio, $this->estadosSocio, 'estado_socio');
        $grado = $this->catalogo('grados', $s->grado);
        $arma = $this->catalogo('armas_especialidades', $s->arma_especialidad);
        $destino = $this->catalogo('destinos', $s->destino);

        try {
            $id = DB::transaction(function () use ($s, $estado, $grado, $arma, $destino) {
                $fechas = $this->fechasRegistro($s);
                $persona = $this->crearPersona($s, 'SOCIO', 'socio', $s->id_titular, $s->direccion);

                $id = DB::table('socios_titulares')->insertGetId($fechas + [
                    'persona_id' => $persona,
                    'grado_id' => $grado,
                    'arma_id' => $arma,
                    'destino_id' => $destino,
                    'boleta_pago' => trim((string) $s->boleta_pago) ?: 'S/N',
                    'codigo_cossmil' => trim((string) $s->codigo_cossmil) ?: 'S/N',
                    'situacion_actual' => $this->texto($s->situacion_actual, 100),
                    'fecha_alta_ejercito' => $this->fecha($s->fecha_alta_ejercito),
                    'fecha_alta_coe' => $this->fecha($s->fecha_alta_coe),
                    'estado_socio' => $estado,
                ]);
                $this->registrar('socio', $s->id_titular, $id, $s);
                return $id;
            });
            $this->contar('socios migrados');
            return $id;
        } catch (Throwable $e) {
            $this->contar('socios con ERROR');
            $this->reporte[] = ['ERROR', 'socio', $s->id_titular, $e->getMessage()];
            return null;
        }
    }

    private function migrarBeneficiario(object $b, int $socioId): void
    {
        $estado = $this->estado($b->estado_beneficiario, $this->estadosBeneficiario, 'estado_beneficiario');
        $porTitular = $this->estado($b->estado_por_titular, $this->estadosBeneficiario, 'estado_por_titular');
        $parentesco = $this->catalogo('parentescos', $b->parentesco);

        try {
            DB::transaction(function () use ($b, $socioId, $estado, $porTitular, $parentesco) {
                $persona = $this->crearPersona($b, 'BENEFICIARIO', 'beneficiario', $b->id, null);

                $obs = trim((string) $b->observacion);
                $nota = trim((string) $b->nota);
                if ($nota !== '' && !in_array(mb_strtoupper($nota), ['SIN', 'S/N', 'ACT.', 'ACT'], true)) {
                    $obs = trim($obs . "\nNota: " . $nota);
                }

                $id = DB::table('beneficiarios_titulares')->insertGetId($this->fechasRegistro($b) + [
                    'persona_id' => $persona,
                    'socio_titular_id' => $socioId,
                    'parentesco_id' => $parentesco,
                    'codigo_cossmil' => $this->texto($b->codigo_cossmil, 255),
                    'fecha_alta_coe' => $this->fecha($b->fecha_alta_coe),
                    'estado_beneficiario' => $estado,
                    'estado_por_titular' => $porTitular,
                    'observacion' => $obs !== '' ? $obs : null,
                ]);
                $this->registrar('beneficiario', $b->id, $id, $b);
            });
            $this->contar('beneficiarios migrados');
        } catch (Throwable $e) {
            $this->contar('beneficiarios con ERROR');
            $this->reporte[] = ['ERROR', 'beneficiario', $b->id, $e->getMessage()];
        }
    }

    private function crearPersona(object $r, string $tipoPersona, string $tipo, int $legacyId, ?string $direccion): int
    {
        [$ci, $complemento] = $this->partirCi($r->ci);

        if ($ci !== null && DB::table('personas')->where('ci', $ci)->exists()) {
            $this->contar('CI repetidos (entran sin CI, revisar)');
            $this->reporte[] = ['AVISO', $tipo, $legacyId, "CI repetido: {$r->ci}. Se guardo sin CI"];
            $ci = null;
            $complemento = null;
        }

        return DB::table('personas')->insertGetId($this->fechasRegistro($r) + [
            'ci' => $ci,
            'complemento' => $complemento,
            'nombres' => $this->texto($r->nombres, 150, true) ?? 'SIN NOMBRE',
            'paterno' => $this->texto($r->paterno, 100, true),
            'materno' => $this->texto($r->materno, 100, true),
            'fecha_nacimiento' => $this->fecha($r->fecha_nacimiento),
            'tipo_sangre' => $this->texto($r->tipo_sangre, 10, true),
            'telf_cel' => $this->texto($r->telf_cel, 50),
            'direccion' => $this->texto($direccion, 255),
            'foto' => $this->texto($r->foto, 255),
            'tipo_persona' => $tipoPersona,
        ]);
    }

    private function partirCi(?string $valor): array
    {
        $v = $this->texto($valor, 255, true);
        if ($v === null || !preg_match('/\d/', $v)) {
            return [null, null];
        }
        $v = str_replace('.', '', $v);
        $dep = 'LP|CB|CBBA|SC|SCZ|OR|PT|TJ|CH|BE|BN|PD|PA';
        if (preg_match("/^(\d{4,10})(?:\s*-\s*(\d[A-Z]|[A-Z]\d|[A-Z]))?\s*-?\s*(?:{$dep})?$/", $v, $m)) {
            return [$m[1], ($m[2] ?? '') !== '' ? $m[2] : null];
        }
        return [mb_substr(trim($v), 0, 50), null];
    }

    private function texto(?string $valor, int $max, bool $mayusculas = false): ?string
    {
        $v = trim((string) $valor);
        if (in_array(mb_strtoupper($v), ['', '0', '-', 'S/N', 'SN', 'ACT.', 'ACT', 'NULL', 'N/A'], true)) {
            return null;
        }
        return mb_substr($mayusculas ? mb_strtoupper($v) : $v, 0, $max);
    }

    private function fecha(?string $valor): ?string
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $valor, $m)) {
            return null;
        }
        if ((int) $m[1] < 1900 || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }
        return "{$m[1]}-{$m[2]}-{$m[3]}";
    }

    private function fechasRegistro(object $r): array
    {
        $ok = fn ($v) => $this->fecha($v) !== null ? $v : now();
        return ['created_at' => $ok($r->created_at), 'updated_at' => $ok($r->updated_at)];
    }

    private function estado(?string $valor, array $mapa, string $campo): string
    {
        $v = mb_strtoupper(trim((string) $valor));
        if (isset($mapa[$v])) {
            return $mapa[$v];
        }
        $this->desconocidos[$campo][$v] = ($this->desconocidos[$campo][$v] ?? 0) + 1;
        return 'ACTIVO'; // solo para poder simular: sin --dry-run no se guarda nada
    }

    private function catalogo(string $tabla, ?string $valor): ?int
    {
        $max = ['grados' => 100, 'parentescos' => 100][$tabla] ?? 150;
        $nombre = $this->texto($valor, $max, true);
        if ($nombre === null) {
            return null;
        }
        if (isset($this->catalogos[$tabla][$nombre])) {
            return $this->catalogos[$tabla][$nombre];
        }
        $id = DB::table($tabla)->whereRaw('UPPER(TRIM(nombre)) = ?', [$nombre])->orderBy('id')->value('id');
        if (!$id) {
            $datos = ['nombre' => $nombre, 'created_at' => now(), 'updated_at' => now()];
            if ($tabla === 'parentescos') {
                $datos['aplica_limite_edad'] = str_starts_with($nombre, 'HIJ');
            }
            $id = DB::table($tabla)->insertGetId($datos);
            $this->contar("nuevos en {$tabla}");
        }
        return $this->catalogos[$tabla][$nombre] = $id;
    }

    private function registrar(string $tipo, int $legacyId, int $nuevoId, object $original): void
    {
        DB::table('migracion_siscoe')->insert([
            'tipo' => $tipo,
            'legacy_id' => $legacyId,
            'nuevo_id' => $nuevoId,
            'original' => json_encode($original, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
        ]);
    }

    private function contar(string $clave): void
    {
        $this->conteo[$clave] = ($this->conteo[$clave] ?? 0) + 1;
    }

    private function guardarReporte(): string
    {
        $ruta = storage_path('app/reporte-migracion-siscoe.csv');
        $f = fopen($ruta, 'w');
        fputcsv($f, ['nivel', 'tipo', 'id_viejo', 'detalle'], ',', '"', '');
        foreach ($this->reporte as $fila) {
            fputcsv($f, $fila, ',', '"', '');
        }
        fclose($f);
        return $ruta;
    }
}
