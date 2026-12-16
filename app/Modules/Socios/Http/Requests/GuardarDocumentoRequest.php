<?php

namespace App\Modules\Socios\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarDocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo_documento' => 'required|string',
            'archivo'        => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'descripcion'    => 'nullable|string|max:500',
        ];
    }
}
