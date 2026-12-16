<?php

namespace App\Modules\Socios\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ActualizarSocioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombres' => 'required|string|max:255',
            'paterno' => 'required|string|max:255',
            'materno' => 'nullable|string|max:255',
            'foto'    => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ];
    }
}
