<?php

namespace App\Modules\Guardia\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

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
            'placa' => 'nullable|required_if:con_vehiculo,true|string|max:25',
            'conductor' => 'required|string|max:150',
            'grado' => 'nullable|string|max:80',
            'categoria' => 'required|in:Socio activo,Beneficiario,Visitante,Particular,Invitado,Institucional',
            'tipo_vehiculo' => 'nullable|required_if:con_vehiculo,true|in:Automóvil,Vagoneta,Camioneta,Motocicleta,Institucional,Peatonal',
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
            'placa.required_if' => 'La placa del vehículo es obligatoria cuando ingresa con vehículo.',
            'tipo_vehiculo.required_if' => 'El tipo de vehículo es obligatorio cuando ingresa con vehículo.',
            'conductor.required' => 'Debe identificar o escribir el nombre del conductor / persona antes de continuar.',
            'destino.required' => 'El destino es obligatorio.',
        ];
    }
}
