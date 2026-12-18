<?php

namespace App\Modules\Carnetizacion\Http\Requests;

use App\Models\BeneficiarioTitular;
use App\Modules\Carnetizacion\Actions\Beneficiarios\DarDeBaja;
use App\Modules\Carnetizacion\Actions\Documentos\GuardarDocumento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DarDeBajaBeneficiarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('carnetizacion-editar') ?? false;
    }

    public function rules(): array
    {
        /** @var BeneficiarioTitular $beneficiario */
        $beneficiario = $this->route('beneficiario');
        $beneficiario->loadMissing('parentescoRel');

        return [
            'motivo' => ['required', Rule::in(DarDeBaja::motivosPara($beneficiario))],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'observacion' => ['nullable', 'string', 'max:2000', 'required_if:motivo,OTRO'],
            'documento' => ['nullable', 'file', 'mimes:'.GuardarDocumento::MIMES, 'max:'.GuardarDocumento::MAX_KB],
        ];
    }

    public function attributes(): array
    {
        return [
            'motivo' => 'motivo',
            'fecha' => 'fecha de la baja',
            'observacion' => 'observación',
            'documento' => 'documento',
        ];
    }
}
