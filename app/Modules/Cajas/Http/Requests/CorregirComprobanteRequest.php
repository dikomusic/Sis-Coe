<?php

namespace App\Modules\Cajas\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CorregirComprobanteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'numero_factura' => 'required|string|max:50',
            'metodo_pago'    => 'required|in:EFECTIVO,QR,EXONERADO',
            'nota'           => 'nullable|string|max:200',
        ];
    }

    public function messages(): array
    {
        return [
            'numero_factura.required' => 'El número de factura o recibo es obligatorio.',
            'metodo_pago.in'          => 'Seleccione un método de pago válido.',
        ];
    }
}
