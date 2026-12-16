<?php

namespace App\Modules\Seguridad\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'name'         => 'required|string|max:255',
            'email'        => 'required|email|unique:users,email',
            'password'     => 'required|min:6|confirmed',
            'rol'          => 'required|in:ADMIN,CAJERO,CAJAS,USUARIO,INVITADO,GUARDIA,GUARDIA_SALONERO,SUPERVISOR_GUARDIA',
            'turno_codigo' => 'nullable|in:MANANA,TARDE,NOCHE',
        ];
    }
}
