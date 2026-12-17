<?php

namespace App\Modules\Cajas\Http\Requests;

use App\Models\Instructor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarProfesorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isAdmin() || $this->user()?->isCajero());
    }

    protected function prepareForValidation(): void
    {
        $ciLimpio = is_string($this->ci) ? mb_strtoupper(trim($this->ci), 'UTF-8') : null;
        if ($ciLimpio !== null && (in_array($ciLimpio, ['', 'SN', 'S/N', 'S/CI', 'SIN CI', '-', '0', 'N/A'], true) || str_starts_with($ciLimpio, 'INST-'))) {
            $ciLimpio = null;
        }

        $this->merge([
            'nombres'      => is_string($this->nombres) ? mb_strtoupper(trim($this->nombres), 'UTF-8') : $this->nombres,
            'paterno'      => is_string($this->paterno) ? mb_strtoupper(trim($this->paterno), 'UTF-8') : $this->paterno,
            'materno'      => is_string($this->materno) && trim($this->materno) !== '' ? mb_strtoupper(trim($this->materno), 'UTF-8') : null,
            'ci'           => $ciLimpio,
            'telf_cel'     => is_string($this->telf_cel) && trim($this->telf_cel) !== '' ? trim($this->telf_cel) : null,
            'especialidad' => is_string($this->especialidad) ? mb_strtoupper(trim($this->especialidad), 'UTF-8') : $this->especialidad,
            'estado'       => is_string($this->estado) ? strtoupper(trim($this->estado)) : 'ACTIVO',
        ]);
    }

    public function rules(): array
    {
        $instructor = Instructor::find($this->route('id'));
        $personaId = $instructor?->persona_id;

        return [
            'nombres'      => ['required', 'string', 'max:100'],
            'paterno'      => ['required', 'string', 'max:100'],
            'materno'      => ['nullable', 'string', 'max:100'],
            'ci'           => ['nullable', 'string', 'max:30', Rule::unique('personas', 'ci')->ignore($personaId)],
            'telf_cel'     => ['nullable', 'string', 'max:30'],
            'especialidad' => ['required', 'string', 'max:120'],
            'estado'       => ['required', 'in:ACTIVO,INACTIVO'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombres.required'      => 'El nombre del profesor es obligatorio.',
            'paterno.required'      => 'El apellido paterno del profesor es obligatorio.',
            'ci.unique'             => 'Ese número de carnet (CI) ya pertenece a otra persona registrada.',
            'especialidad.required' => 'Debe indicar el área o especialidad del profesor.',
            'estado.in'             => 'El estado debe ser ACTIVO o INACTIVO.',
        ];
    }
}
