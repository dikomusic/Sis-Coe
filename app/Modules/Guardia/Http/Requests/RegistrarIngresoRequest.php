<?php

namespace App\Modules\Guardia\Http\Requests;

use App\Modules\Guardia\Support\GuardiaCatalogos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrarIngresoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'con_vehiculo' => filter_var($this->input('con_vehiculo', true), FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    public function rules(): array
    {
        return [
            'con_vehiculo' => 'required|boolean',
            'placa' => 'nullable|string|max:25',
            'conductor' => 'required|string|max:150',
            'grado' => 'nullable|string|max:80',
            'categoria' => ['required', Rule::in(GuardiaCatalogos::CATEGORIAS_VALIDAS)],
            'tipo_vehiculo' => [
                'nullable',
                Rule::in(array_merge(GuardiaCatalogos::TIPOS_VEHICULO, ['Peatonal'])),
            ],
            'destino' => 'required|string|max:150',
            'telefono' => 'nullable|string|max:30',
            'carnet_ci' => 'nullable|string|max:30',
            'persona_id' => 'nullable|integer|exists:personas,id',
            'observaciones' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'conductor.required' => 'Debe identificar o escribir el nombre completo de la persona o conductor.',
            'destino.required' => 'Debe seleccionar el lugar de ingreso o destino.',
            'categoria.required' => 'Debe seleccionar una categoría.',
        ];
    }
}
