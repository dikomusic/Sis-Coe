<?php

namespace App\Modules\Guardia\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegistrarIngresoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'placa' => 'required|string|max:25',
            'conductor' => 'required|string|max:150',
            'categoria' => 'required|in:Socio activo,Beneficiario,Visitante,Particular,Invitado,Institucional',
            'tipo_vehiculo' => 'required|in:Automóvil,Vagoneta,Camioneta,Motocicleta,Institucional',
            'destino' => 'required|string|max:150',
            'telefono' => 'nullable|string|max:30',
            'carnet_ci' => 'nullable|string|max:30',
            'persona_id' => 'nullable|integer',
            'observaciones' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'placa.required' => 'La placa del vehículo es obligatoria.',
            'conductor.required' => 'Debe identificar al conductor antes de continuar.',
            'destino.required' => 'El destino es obligatorio.',
        ];
    }
}
