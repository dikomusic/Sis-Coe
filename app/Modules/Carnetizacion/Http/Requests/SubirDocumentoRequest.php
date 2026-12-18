<?php

namespace App\Modules\Carnetizacion\Http\Requests;

use App\Models\SocioTitular;
use App\Modules\Carnetizacion\Actions\Documentos\GuardarDocumento;
use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubirDocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('carnetizacion-editar') ?? false;
    }

    public function rules(): array
    {
        /** @var SocioTitular $socio */
        $socio = $this->route('socio');
        $personas = $socio->beneficiarios()->pluck('persona_id')->push($socio->persona_id)->all();

        return [
            'persona_id' => ['required', 'integer', Rule::in($personas)],
            'tipo_documento' => ['required', Rule::in(array_keys(CatalogosCarnetizacion::TIPOS_DOCUMENTO))],
            'archivo' => ['required', 'file', 'mimes:'.GuardarDocumento::MIMES, 'max:'.GuardarDocumento::MAX_KB],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'persona_id' => 'persona',
            'tipo_documento' => 'tipo de documento',
            'archivo' => 'archivo',
            'descripcion' => 'descripción',
        ];
    }
}
