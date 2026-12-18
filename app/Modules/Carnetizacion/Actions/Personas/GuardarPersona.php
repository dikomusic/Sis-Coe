<?php

namespace App\Modules\Carnetizacion\Actions\Personas;

use App\Models\Persona;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Crea o actualiza un registro en la tabla `personas`, promueve `tipo_persona` cuando
 * un PARTICULAR pasa a SOCIO/BENEFICIARIO, y optimiza/recorta la foto a relación 21:27 (CR80).
 */
final class GuardarPersona
{
    public const CAMPOS = [
        'ci', 'complemento', 'paterno', 'materno', 'nombres',
        'fecha_nacimiento', 'genero', 'tipo_sangre', 'telf_cel', 'direccion',
    ];

    /** Relación exacta de la foto en el PDF CR80 (21 × 27 mm a ~380 DPI) */
    private const FOTO_ANCHO_PX = 315;

    private const FOTO_ALTO_PX = 405;

    public function handle(array $datos, ?Persona $persona = null, ?UploadedFile $foto = null, ?string $tipoPersona = null): Persona
    {
        $persona ??= new Persona();

        $campos = Arr::only($datos, self::CAMPOS);
        $persona->fill(array_intersect_key($campos, array_flip(array_keys($datos))));

        if ($tipoPersona) {
            // Al crear o al promover un PARTICULAR existente en Cajas a SOCIO/BENEFICIARIO, actualizar tipo_persona
            if (! $persona->exists || $persona->tipo_persona === 'PARTICULAR') {
                $persona->tipo_persona = $tipoPersona;
            }
        }

        if ($foto) {
            $anterior = $persona->foto;
            $persona->foto = $this->optimizarYGuardarFoto($foto);
            if ($anterior && $anterior !== $persona->foto) {
                Storage::disk('public')->delete(ltrim(preg_replace('#^storage/#', '', $anterior), '/'));
            }
        }

        $persona->save();

        return $persona;
    }

    /**
     * Recorta centrado a relación 21:27 y comprime a JPEG 85% (~20-30 KB) para evitar
     * caras estiradas en credenciales CR80 y picos de RAM en generación de PDFs por lote.
     */
    private function optimizarYGuardarFoto(UploadedFile $foto): string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagejpeg')) {
            return $foto->store('fotos', 'public');
        }

        $contenido = @file_get_contents($foto->getRealPath());
        if ($contenido === false) {
            return $foto->store('fotos', 'public');
        }

        $origen = @imagecreatefromstring($contenido);
        if (! $origen) {
            return $foto->store('fotos', 'public');
        }

        $anchoOrig = imagesx($origen);
        $altoOrig = imagesy($origen);
        $ratioObjetivo = self::FOTO_ANCHO_PX / self::FOTO_ALTO_PX;
        $ratioOrig = $anchoOrig / max(1, $altoOrig);

        if ($ratioOrig > $ratioObjetivo) {
            $altoRecorte = $altoOrig;
            $anchoRecorte = (int) round($altoOrig * $ratioObjetivo);
            $srcX = (int) floor(($anchoOrig - $anchoRecorte) / 2);
            $srcY = 0;
        } else {
            $anchoRecorte = $anchoOrig;
            $altoRecorte = (int) round($anchoOrig / $ratioObjetivo);
            $srcX = 0;
            // Ligero sesgo hacia arriba (25%) para priorizar rostro en retratos verticales
            $srcY = (int) floor(($altoOrig - $altoRecorte) * 0.25);
        }

        $destino = imagecreatetruecolor(self::FOTO_ANCHO_PX, self::FOTO_ALTO_PX);
        $blanco = imagecolorallocate($destino, 255, 255, 255);
        imagefill($destino, 0, 0, $blanco);
        imagecopyresampled(
            $destino,
            $origen,
            0,
            0,
            $srcX,
            $srcY,
            self::FOTO_ANCHO_PX,
            self::FOTO_ALTO_PX,
            $anchoRecorte,
            $altoRecorte
        );

        ob_start();
        imagejpeg($destino, null, 85);
        $jpegBinario = ob_get_clean();

        imagedestroy($origen);
        imagedestroy($destino);

        if (! $jpegBinario) {
            return $foto->store('fotos', 'public');
        }

        $ruta = 'fotos/'.Str::uuid()->toString().'.jpg';
        Storage::disk('public')->put($ruta, $jpegBinario);

        return $ruta;
    }
}
