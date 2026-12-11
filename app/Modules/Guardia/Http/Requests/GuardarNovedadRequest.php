<?php

namespace App\Modules\Guardia\Http\Requests;

use App\Modules\Guardia\Support\GuardiaCatalogos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarNovedadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::in(GuardiaCatalogos::TIPOS_NOVEDAD)],
            'descripcion' => 'required|string|max:2000',
            'responsable' => 'required|string|max:120',
            'vehiculo_placa' => 'nullable|string|max:25',
            'observaciones_adicionales' => 'nullable|string|max:1000',
            'foto_comprimida' => 'nullable|string|max:600000',
            'foto_archivo' => 'nullable|image|max:10240',
        ];
    }

    public function messages(): array
    {
        return [
            'descripcion.required' => 'La descripción de la novedad es obligatoria.',
            'responsable.required' => 'Debe seleccionar el guardia responsable.',
            'foto_archivo.image' => 'El archivo adjunto debe ser una imagen válida.',
        ];
    }
}
