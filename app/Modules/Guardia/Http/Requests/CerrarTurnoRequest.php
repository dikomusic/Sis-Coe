<?php

namespace App\Modules\Guardia\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CerrarTurnoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'guardia_saliente' => 'required|string|max:120',
            'guardia_entrante' => 'required|string|max:120',
            'observaciones' => 'nullable|string|max:2000',
            'novedades_importantes' => 'nullable|string|max:2000',
            'rectifica_informe_id' => 'nullable|integer|exists:guardia_informes_turnos,id',
        ];
    }
}
