<?php

namespace App\Modules\Cajas\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReponerTarjetaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isAdmin() || $this->user()?->isCajero());
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'numero_factura' => is_string($this->numero_factura) ? mb_strtoupper(trim($this->numero_factura), 'UTF-8') : $this->numero_factura,
            'motivo'         => is_string($this->motivo) && trim($this->motivo) !== '' ? trim($this->motivo) : 'Reposición por pérdida de tarjeta física',
        ]);
    }

    public function rules(): array
    {
        return [
            'numero_factura' => ['required', 'string', 'max:80'],
            'motivo'         => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'numero_factura.required' => 'Ingrese el N° de Factura o Recibo por la reposición de Bs. 20.00.',
        ];
    }
}
