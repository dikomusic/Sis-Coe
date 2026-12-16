<?php

namespace App\Modules\Cajas\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isAdmin() || $this->user()?->isCajero());
    }

    protected function prepareForValidation(): void
    {
        $ciLimpio = isset($this->ci) ? trim((string) $this->ci) : '';
        $ciUpper = mb_strtoupper($ciLimpio, 'UTF-8');
        $esPlaceholder = in_array($ciUpper, ['', 'SN', 'S/N', 'S/CI', 'SIN CI', '-', '0', 'N/A'], true);

        $this->merge([
            'nombres'   => isset($this->nombres) ? mb_strtoupper(trim((string) $this->nombres), 'UTF-8') : null,
            'paterno'   => isset($this->paterno) && trim((string) $this->paterno) !== '' ? mb_strtoupper(trim((string) $this->paterno), 'UTF-8') : null,
            'materno'   => isset($this->materno) && trim((string) $this->materno) !== '' ? mb_strtoupper(trim((string) $this->materno), 'UTF-8') : null,
            'ci'        => $esPlaceholder ? null : $ciUpper,
            'telf_cel'  => isset($this->telf_cel) && trim((string) $this->telf_cel) !== '' ? trim((string) $this->telf_cel) : null,
            'direccion' => isset($this->direccion) && trim((string) $this->direccion) !== '' ? mb_strtoupper(trim((string) $this->direccion), 'UTF-8') : null,
        ]);
    }

    public function rules(): array
    {
        $personaId = (int) $this->route('id');

        return [
            'nombres'   => 'sometimes|required|string|max:120',
            'paterno'   => 'nullable|string|max:100',
            'materno'   => 'nullable|string|max:100',
            'ci'        => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('personas', 'ci')->ignore($personaId),
            ],
            'telf_cel'  => 'nullable|string|max:30',
            'direccion' => 'nullable|string|max:200',
        ];
    }

    public function messages(): array
    {
        return [
            'nombres.required' => 'El nombre es obligatorio.',
            'ci.unique'        => 'Ese número de Carnet de Identidad ya pertenece a otra persona registrada.',
        ];
    }
}
