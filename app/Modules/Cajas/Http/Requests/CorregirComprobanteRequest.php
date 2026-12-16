<?php

namespace App\Modules\Cajas\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CorregirComprobanteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isAdmin() || $this->user()?->isCajero());
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'numero_factura' => is_string($this->numero_factura) ? mb_strtoupper(trim($this->numero_factura), 'UTF-8') : $this->numero_factura,
            'nota'           => is_string($this->nota) ? trim($this->nota) : $this->nota,
        ]);
    }

    public function rules(): array
    {
        return [
            'numero_factura' => 'required|string|max:50',
            'nota'           => 'nullable|string|max:200',
        ];
    }

    public function messages(): array
    {
        return [
            'numero_factura.required' => 'El número de factura o recibo es obligatorio.',
        ];
    }
}
