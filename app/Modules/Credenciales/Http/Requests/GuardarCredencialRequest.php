<?php

namespace App\Modules\Credenciales\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarCredencialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fecha_emision'     => 'required|date',
            'estado'            => 'required|in:activo,inactivo',
            'estado_credencial' => 'required|string',
            'imagen_frontal'    => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
            'imagen_trasera'    => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
        ];
    }
}
