<?php

namespace App\Modules\Cajas\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CambiarTemporadaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isAdmin() || $this->user()?->isCajero());
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'temporada' => strtoupper(trim((string) $this->input('temporada', 'REGULAR'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'temporada' => ['required', 'in:REGULAR,VACACIONES'],
        ];
    }

    public function messages(): array
    {
        return [
            'temporada.in' => 'La temporada seleccionada debe ser REGULAR o VACACIONES.',
        ];
    }
}
