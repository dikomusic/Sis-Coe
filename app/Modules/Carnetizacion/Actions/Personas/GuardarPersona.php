<?php

namespace App\Modules\Carnetizacion\Actions\Personas;

use App\Models\Persona;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

/**
 * Crea o actualiza un registro en la tabla `personas`, incluida su fotografía.
 */
final class GuardarPersona
{
    public const CAMPOS = [
        'ci', 'complemento', 'paterno', 'materno', 'nombres',
        'fecha_nacimiento', 'genero', 'tipo_sangre', 'telf_cel', 'direccion',
    ];

    public function handle(array $datos, ?Persona $persona = null, ?UploadedFile $foto = null, ?string $tipoPersona = null): Persona
    {
        $persona ??= new Persona();

        $campos = Arr::only($datos, self::CAMPOS);
        $persona->fill(array_intersect_key($campos, array_flip(array_keys($datos))));

        if ($tipoPersona && ! $persona->exists) {
            $persona->tipo_persona = $tipoPersona;
        }

        if ($foto) {
            $anterior = $persona->foto;
            $persona->foto = $foto->store('fotos', 'public');
            if ($anterior && $anterior !== $persona->foto) {
                Storage::disk('public')->delete($anterior);
            }
        }

        $persona->save();

        return $persona;
    }
}
