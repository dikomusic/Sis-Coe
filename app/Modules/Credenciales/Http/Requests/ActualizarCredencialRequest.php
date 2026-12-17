<?php

namespace App\Modules\Credenciales\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ActualizarCredencialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'estado'            => 'required|in:activo,inactivo',
            'estado_credencial' => 'required|string',
        ];
    }
}
