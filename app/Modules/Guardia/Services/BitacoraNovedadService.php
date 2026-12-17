<?php

namespace App\Modules\Guardia\Services;

use App\Models\GuardiaNovedad;
use App\Modules\Guardia\Contracts\NovedadRepositoryInterface;
use App\Modules\Guardia\DTOs\GuardarNovedadDTO;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

class BitacoraNovedadService
{
    public function __construct(
        protected NovedadRepositoryInterface $novedadRepo
    ) {}

    public function listar(array $filtros = []): Collection
    {
        return $this->novedadRepo->listarConFiltros($filtros);
    }

    public function registrar(GuardarNovedadDTO $dto): GuardiaNovedad
    {
        $fotoLigera = $this->normalizarYComprimirFoto($dto->fotoComprimida, $dto->fotoArchivo);

        return $this->novedadRepo->create([
            'user_id' => $dto->userId,
            'tipo' => $dto->tipo,
            'descripcion' => $dto->descripcion,
            'responsable' => $dto->responsable,
            'vehiculo_placa' => $dto->vehiculoPlaca,
            'observaciones_adicionales' => $dto->observacionesAdicionales,
            'foto_comprimida' => $fotoLigera,
            'fecha_registro' => now(),
        ]);
    }

    /**
     * Comprime y normaliza la fotografía a JPEG liviano (máx. 720px, calidad 60)
     * para almacenar en PostgreSQL y renderizar de forma nativa en PDF (DomPDF).
     */
    protected function normalizarYComprimirFoto(?string $base64DataUri, ?UploadedFile $archivo): ?string
    {
        $rawBytes = null;

        if ($archivo && $archivo->isValid()) {
            $rawBytes = @file_get_contents($archivo->getRealPath());
        } elseif ($base64DataUri && preg_match('/^data:image\/[a-zA-Z0-9.+-]+;base64,(.+)$/', $base64DataUri, $m)) {
            $rawBytes = base64_decode($m[1], true);
        }

        if (!$rawBytes) {
            return null;
        }

        if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
            return $base64DataUri && str_starts_with($base64DataUri, 'data:image/jpeg;base64,')
                ? $base64DataUri
                : null;
        }

        $src = @imagecreatefromstring($rawBytes);
        if (!$src) {
            return null;
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        $maxSide = 720;

        if ($origW > $maxSide || $origH > $maxSide) {
            $ratio = min($maxSide / max(1, $origW), $maxSide / max(1, $origH));
            $newW = max(1, (int) round($origW * $ratio));
            $newH = max(1, (int) round($origH * $ratio));
            $dst = imagecreatetruecolor($newW, $newH);
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagefill($dst, 0, 0, $white);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
            imagedestroy($src);
            $src = $dst;
        }

        ob_start();
        imagejpeg($src, null, 60);
        $jpegBytes = ob_get_clean();
        imagedestroy($src);

        if (!$jpegBytes) {
            return null;
        }

        return 'data:image/jpeg;base64,' . base64_encode($jpegBytes);
    }
}
