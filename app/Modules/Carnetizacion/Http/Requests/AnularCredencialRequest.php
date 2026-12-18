<?php

namespace App\Modules\Carnetizacion\Http\Requests;

use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnularCredencialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('carnetizacion-editar') ?? false;
    }

    public function rules(): array
    {
        return [
            'motivo_estado' => ['required', Rule::in(array_keys(CatalogosCarnetizacion::MOTIVOS_ANULACION_CREDENCIAL))],
        ];
    }

    public function attributes(): array
    {
        return [
            'motivo_estado' => 'motivo de anulación',
        ];
    }
}
