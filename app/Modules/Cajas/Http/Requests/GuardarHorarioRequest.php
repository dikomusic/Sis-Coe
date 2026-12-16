<?php

namespace App\Modules\Cajas\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarHorarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isAdmin() || $this->user()?->isCajero());
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'dias_resumen' => is_string($this->dias_resumen) ? mb_strtoupper(trim($this->dias_resumen), 'UTF-8') : '',
            'temporada'    => strtoupper(trim((string) $this->input('temporada', 'REGULAR'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'disciplina_id'    => 'required|integer|exists:disciplinas,id',
            'ambiente_id'      => 'nullable|integer|exists:ambientes,id',
            'nivel_id'         => 'nullable|integer|exists:niveles,id',
            'instructor_id'    => 'nullable|integer|exists:instructores,id',
            'dias_resumen'     => 'required|string|max:100',
            'hora_inicio'      => 'required|date_format:H:i',
            'hora_fin'         => 'required|date_format:H:i|after:hora_inicio',
            'capacidad_maxima' => 'required|integer|min:1|max:999',
            'temporada'        => 'required|in:REGULAR,VACACIONES',
        ];
    }

    public function messages(): array
    {
        return [
            'disciplina_id.required' => 'Seleccione una disciplina.',
            'hora_fin.after'         => 'La hora de finalización debe ser posterior a la hora de inicio.',
            'capacidad_maxima.min'   => 'La capacidad máxima debe ser al menos 1.',
        ];
    }
}
