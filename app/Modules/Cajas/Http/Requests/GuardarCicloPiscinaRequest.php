<?php

namespace App\Modules\Cajas\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarCicloPiscinaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isAdmin() || $this->user()?->isCajero());
    }

    protected function prepareForValidation(): void
    {
        $nombre = $this->input('nombre');
        $this->merge([
            'nombre'      => is_string($nombre) ? mb_strtoupper(trim($nombre), 'UTF-8') : '',
            'observacion' => is_string($this->observacion) && trim($this->observacion) !== ''
                ? trim($this->observacion)
                : null,
            'activar'     => $this->boolean('activar', true),
        ]);
    }

    public function rules(): array
    {
        return [
            'ciclo_id'     => ['nullable', 'integer', 'exists:ciclos_piscina,id'],
            'nombre'       => ['required', 'string', 'min:3', 'max:100'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin'    => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'observacion'  => ['nullable', 'string', 'max:255'],
            'activar'      => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required'          => 'Ingrese un nombre para el ciclo (ej. CICLO DICIEMBRE 2026).',
            'fecha_inicio.required'    => 'Seleccione la fecha de inicio de las 4 semanas.',
            'fecha_fin.required'       => 'Seleccione la fecha de cierre del ciclo de piscina.',
            'fecha_fin.after_or_equal' => 'La fecha de cierre no puede ser anterior al inicio del ciclo.',
        ];
    }
}
