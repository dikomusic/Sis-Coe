<?php

namespace App\Modules\Guardia\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarNovedadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo' => 'required|in:Observación,Incidente,Situación relevante',
            'descripcion' => 'required|string|max:2000',
            'responsable' => 'required|string|max:120',
            'vehiculo_placa' => 'nullable|string|max:25',
            'observaciones_adicionales' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'descripcion.required' => 'La descripción de la novedad es obligatoria.',
            'responsable.required' => 'Debe seleccionar el guardia responsable.',
        ];
    }
}
