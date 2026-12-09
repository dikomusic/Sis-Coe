<?php

namespace App\Modules\Carnetizacion\Actions\Documentos;

use App\Models\DocumentoRespaldo;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * Guarda documentos de respaldo en disco privado y registra en `documentos_respaldo`.
 */
final class GuardarDocumento
{
    public const MIMES = 'pdf,jpg,jpeg,png';

    public const MAX_KB = 10240;

    public function handle(
        Persona $persona,
        string $tipoDocumento,
        UploadedFile $archivo,
        ?User $usuario = null,
        ?string $descripcion = null
    ): DocumentoRespaldo {
        return DocumentoRespaldo::create([
            'persona_id' => $persona->id,
            'tipo_documento' => $tipoDocumento,
            'ruta_archivo' => $archivo->store('documentos/'.$persona->id, 'local'),
            'descripcion' => $descripcion,
            'creado_por' => $usuario?->id,
        ]);
    }
}
