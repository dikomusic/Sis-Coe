<?php

namespace App\Modules\Cajas\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AnularComprobanteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isAdmin() || $this->user()?->isCajero());
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->motivo_anulacion)) {
            $this->merge(['motivo_anulacion' => trim($this->motivo_anulacion)]);
        }
    }

    public function rules(): array
    {
        return [
            'motivo_anulacion' => 'required|string|min:4|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'motivo_anulacion.required' => 'Debe escribir el motivo de la anulación.',
            'motivo_anulacion.min'      => 'El motivo debe tener al menos 4 caracteres.',
        ];
    }
}
