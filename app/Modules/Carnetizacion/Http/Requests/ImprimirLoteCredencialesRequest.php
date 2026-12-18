<?php

namespace App\Modules\Carnetizacion\Http\Requests;

use App\Modules\Carnetizacion\Actions\Credenciales\GenerarPdfCredenciales;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImprimirLoteCredencialesRequest extends FormRequest
{
    public const MAX_LOTE = 40;

    public function authorize(): bool
    {
        return $this->user()?->can('carnetizacion-editar') ?? false;
    }

    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:'.self::MAX_LOTE],
            'ids.*' => ['integer', 'distinct', Rule::exists('credenciales', 'id')],
            'lados' => ['nullable', Rule::in(GenerarPdfCredenciales::LADOS)],
        ];
    }

    public function messages(): array
    {
        return [
            'ids.required' => 'Seleccione al menos una credencial para imprimir.',
            'ids.max' => 'Por rendimiento, puede imprimir hasta '.self::MAX_LOTE.' credenciales por lote.',
        ];
    }
}
