<?php

namespace App\Modules\Guardia\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarVehiculoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'placa' => 'required|string|max:25',
            'tipo' => 'required|in:Automóvil,Vagoneta,Camioneta,Motocicleta,Institucional',
            'marca' => 'required|string|max:80',
            'modelo' => 'required|string|max:80',
            'color' => 'required|string|max:50',
            'propietario_vigente' => 'required|string|max:150',
            'telefono' => 'nullable|string|max:30',
            'grado' => 'nullable|string|max:80',
            'conductores' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'placa.required' => 'La placa única es obligatoria.',
            'marca.required' => 'La marca es obligatoria.',
            'modelo.required' => 'El modelo es obligatorio.',
            'color.required' => 'El color es obligatorio.',
            'propietario_vigente.required' => 'El propietario vigente es obligatorio.',
        ];
    }
}
