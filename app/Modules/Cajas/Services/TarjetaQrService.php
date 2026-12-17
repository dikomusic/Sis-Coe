<?php

namespace App\Modules\Cajas\Services;

use App\Models\TarjetaInscripcion;
use App\Models\AsistenciaTarjeta;
use App\Shared\Services\QrCodeService;

class TarjetaQrService
{
    public function __construct(
        protected QrCodeService $qrService
    ) {}

    /**
     * Generar correlativo de tarjeta institucional: COE-YYYY-XXXXX
     */
    public function generarCodigoTarjeta(): string
    {
        $year = date('Y');
        $ultimoId = TarjetaInscripcion::max('id') ?? 0;
        $correlativo = str_pad($ultimoId + 1, 5, '0', STR_PAD_LEFT);
        return "COE-{$year}-{$correlativo}";
    }

    /**
     * Generar UUID seguro para el QR de la tarjeta delegando en el servicio global
     */
    public function generarTokenQr(): string
    {
        return $this->qrService->generarUuid();
    }

    /**
     * Renderizar el SVG del código QR delegando en el servicio global
     */
    public function generarSvgQr(string $codigoQr, int $size = 140): string
    {
        return $this->qrService->generarSvg($codigoQr, $size);
    }

    /**
     * Inicializar las casillas físicas/digitales de asistencia para la tarjeta
     */
    public function inicializarCasillasAsistencia(TarjetaInscripcion $tarjeta, int $totalClases = 12): void
    {
        // Las casillas se renderizan visualmente en la plantilla física (Cara 2).
        // Los registros en la tabla asistencias_tarjeta se crean dinámicamente cuando el alumno asiste y escanea su QR.
    }

    /**
     * Abreviatura institucional de disciplina para impresión en la banda superior del cartón físico.
     */
    public function abreviarDisciplinaTarjeta(?string $nombreDisciplina): string
    {
        $u = mb_strtoupper(trim((string) $nombreDisciplina), 'UTF-8');
        if ($u === '') {
            return '';
        }
        if (str_contains($u, 'NATACION NI') || str_contains($u, 'NATACIÓN NI')) {
            return 'NATACION P';
        }
        if (str_contains($u, 'PISCINA LIBRE')) {
            return 'NATACION L';
        }
        if ($u === 'NATACION' || $u === 'NATACIÓN') {
            return 'NATACION G';
        }
        return $u;
    }

    /**
     * Genera un código de barras Code 128 real en SVG vectorial puro.
     * - Si recibe dígitos de longitud par (ej. "002512"), usa Code 128C (alta densidad, barras gruesas y limpias).
     * - Si recibe texto alfanumérico, usa Code 128B.
     */
    public function generarCodigoBarrasSvg(string $texto): string
    {
        $limpio = preg_replace('/[^\x20-\x7E]/', '', trim($texto)) ?: '000001';

        // Tabla oficial ISO/IEC 15417 Code 128 (valores 0..106)
        $patrones = [
            '212222','222122','222221','121223','121322','131222','122213','122312','132212','221213',
            '221312','231212','112232','122132','122231','113222','123122','123221','223211','221132',
            '221231','213212','223112','312131','311222','321122','321221','312212','322112','322211',
            '212123','212321','232121','111323','131123','131321','112313','132113','132311','211313',
            '231113','231311','112133','112331','132131','113123','113321','133121','313121','211331',
            '231131','213113','213311','213131','311123','311321','331121','312113','312311','332111',
            '314111','221411','431111','111224','111422','121124','121421','141122','141221','112214',
            '112412','122114','122411','142112','142211','241211','221114','413111','241112','134111',
            '111242','121142','121241','114212','124112','124211','411212','421112','421211','212141',
            '214121','412121','111143','111341','131141','114113','114311','411113','411311','113141',
            '114131','311141','411131','211412','211214','211232','2331112',
        ];

        $esNumericoPar = (bool) preg_match('/^\d{2,}$/', $limpio) && (strlen($limpio) % 2 === 0);

        if ($esNumericoPar) {
            $codigos = [105]; // Start Code C (2 dígitos por símbolo -> barras mucho más gruesas y limpias)
            $checksum = 105;
            $pares = strlen($limpio) / 2;
            for ($i = 0; $i < $pares; $i++) {
                $val = (int) substr($limpio, $i * 2, 2);
                $codigos[] = $val;
                $checksum += $val * ($i + 1);
            }
        } else {
            $codigos = [104]; // Start Code B
            $checksum = 104;
            $len = strlen($limpio);
            for ($i = 0; $i < $len; $i++) {
                $val = ord($limpio[$i]) - 32;
                $codigos[] = $val;
                $checksum += $val * ($i + 1);
            }
        }

        $codigos[] = $checksum % 103;
        $codigos[] = 106; // Stop

        $quiet = 6;
        $x = $quiet;
        $barHeight = 36;
        $rects = [];

        foreach ($codigos as $code) {
            $pat = $patrones[$code];
            $pLen = strlen($pat);
            for ($j = 0; $j < $pLen; $j++) {
                $w = (int) $pat[$j];
                if ($j % 2 === 0) {
                    $rects[] = "<rect x=\"{$x}\" y=\"0\" width=\"{$w}\" height=\"{$barHeight}\" fill=\"#000000\"/>";
                }
                $x += $w;
            }
        }

        $totalW = $x + $quiet;
        $body = implode('', $rects);

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$totalW} {$barHeight}\" preserveAspectRatio=\"none\" shape-rendering=\"crispEdges\" style=\"width:100%;height:100%;display:block;\">{$body}</svg>";
    }

    /**
     * Cargar la tarjeta con todas sus relaciones NDB, QR, código de barras corto Code 128C y disciplina corta.
     */
    public function obtenerTarjetaParaImpresion(int $tarjetaId): array
    {
        $tarjeta = TarjetaInscripcion::with([
            'inscripcion.persona.socioTitular.grado',
            'inscripcion.persona.beneficiarioTitular.socioTitular.grado',
            'inscripcion.horarioCurso.disciplina',
            'inscripcion.horarioCurso.ambiente',
            'inscripcion.horarioCurso.nivel',
            'inscripcion.horarioCurso.instructores.persona',
            'inscripcion.tarifa.modalidad',
            'inscripcion.pago.comprobante',
            'asistencias',
        ])->findOrFail($tarjetaId);

        $qrSvg = $this->generarSvgQr($tarjeta->codigo_qr, 135);
        $digitosLen = strlen((string) $tarjeta->id) > 6 ? 8 : 6;
        $codigoBarras = str_pad((string) $tarjeta->id, $digitosLen, '0', STR_PAD_LEFT);
        $barcodeSvg = $this->generarCodigoBarrasSvg($codigoBarras);
        $disciplinaCorta = $this->abreviarDisciplinaTarjeta($tarjeta->inscripcion?->horarioCurso?->disciplina?->nombre);

        return compact('tarjeta', 'qrSvg', 'barcodeSvg', 'codigoBarras', 'disciplinaCorta');
    }
}
