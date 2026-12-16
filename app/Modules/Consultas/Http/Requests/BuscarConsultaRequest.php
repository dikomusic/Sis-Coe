<?php

namespace App\Modules\Consultas\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BuscarConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'codigo.required' => 'Ingrese un código de credencial para consultar.',
        ];
    }
}
