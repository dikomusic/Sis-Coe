<?php

namespace App\Modules\Cajas\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarDisciplinaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nombre'      => is_string($this->nombre) ? mb_strtoupper(trim($this->nombre), 'UTF-8') : $this->nombre,
            'descripcion' => is_string($this->descripcion) && trim($this->descripcion) !== '' ? trim($this->descripcion) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nombre'      => ['required', 'string', 'max:100', Rule::unique('disciplinas', 'nombre')],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre de la disciplina es obligatorio.',
            'nombre.unique'   => 'Ya existe una disciplina registrada con ese nombre.',
        ];
    }
}
