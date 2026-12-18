<?php

namespace App\Modules\Carnetizacion\Http\Requests;

use App\Models\SocioTitular;
use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmitirCredencialRequest extends FormRequest
{
    private ?SocioTitular $socioResuelto = null;

    public function authorize(): bool
    {
        return $this->user()?->can('carnetizacion-editar') ?? false;
    }

    public function socio(): SocioTitular
    {
        return $this->socioResuelto ??= SocioTitular::with('beneficiarios')->findOrFail($this->input('socio_id'));
    }

    public function rules(): array
    {
        $socio = $this->socio();
        $personasPermitidas = $socio->beneficiarios->pluck('persona_id')->push($socio->persona_id)->all();

        return [
            'socio_id' => ['required', 'integer', Rule::exists('socios_titulares', 'id')],
            'persona_id' => ['required', 'integer', Rule::in($personasPermitidas)],
            'motivo_estado' => ['required', Rule::in(array_keys(CatalogosCarnetizacion::MOTIVOS_EMISION))],
            'fecha_vencimiento' => ['required', 'date', 'after:today'],
        ];
    }

    public function attributes(): array
    {
        return [
            'persona_id' => 'titular de la credencial',
            'motivo_estado' => 'motivo de emisión',
            'fecha_vencimiento' => 'fecha de vencimiento',
        ];
    }
}
