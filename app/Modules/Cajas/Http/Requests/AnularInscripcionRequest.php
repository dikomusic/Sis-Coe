<?php

namespace App\Modules\Cajas\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AnularInscripcionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isAdmin() || $this->user()?->isCajero());
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nueva_factura' => is_string($this->nueva_factura) && trim($this->nueva_factura) !== ''
                ? mb_strtoupper(trim($this->nueva_factura), 'UTF-8')
                : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'clases_asistidas' => ['required', 'integer', 'min:0', 'max:60'],
            'monto_retenido'   => ['nullable', 'numeric', 'min:0'],
            'nueva_factura'    => ['nullable', 'string', 'max:80'],
            'motivo'           => ['required', 'string', 'min:4', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'clases_asistidas.required' => 'Indique cuántas clases asistió el alumno (0 si no asistió a ninguna).',
            'clases_asistidas.integer'  => 'Las clases asistidas deben ser un número entero.',
            'motivo.required'           => 'Debe indicar el motivo del retiro o anulación.',
            'motivo.min'                => 'El motivo debe tener al menos 4 caracteres.',
        ];
    }
}

