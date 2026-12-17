<?php

namespace App\Modules\Seguridad\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required'    => 'Debe ingresar su correo electrónico.',
            'email.email'       => 'Ingrese un correo electrónico válido.',
            'password.required' => 'Debe ingresar su contraseña.',
        ];
    }
}
