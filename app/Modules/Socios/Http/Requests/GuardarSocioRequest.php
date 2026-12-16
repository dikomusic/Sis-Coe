<?php

namespace App\Modules\Socios\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarSocioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombres'                  => 'required|string|max:255',
            'paterno'                  => 'required|string|max:255',
            'materno'                  => 'nullable|string|max:255',
            'ci'                       => 'required|string|max:50',
            'grado'                    => 'required|string',
            'arma_especialidad'        => 'required|string',
            'arma_especialidad_manual' => 'nullable|string|max:100|required_if:arma_especialidad,OTRO',
            'foto'                     => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ];
    }
}
