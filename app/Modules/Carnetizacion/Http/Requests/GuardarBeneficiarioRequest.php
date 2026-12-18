<?php

namespace App\Modules\Carnetizacion\Http\Requests;

use App\Models\BeneficiarioTitular;
use App\Models\Persona;
use App\Models\SocioTitular;
use App\Modules\Carnetizacion\Actions\Documentos\GuardarDocumento;
use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GuardarBeneficiarioRequest extends FormRequest
{
    use ReglasPersona;

    public function authorize(): bool
    {
        return $this->user()?->can('carnetizacion-editar') ?? false;
    }

    public function nuevo(): bool
    {
        return $this->route('beneficiario') === null;
    }

    public function socio(): SocioTitular
    {
        return $this->route('socio') ?? $this->route('beneficiario')->socioTitular;
    }

    public function personaExistente(): ?Persona
    {
        if (! $this->nuevo() || ! $this->input('ci')) {
            return null;
        }

        return Persona::where('ci', $this->input('ci'))->first();
    }

    protected function prepareForValidation(): void
    {
        $this->prepararPersona();
        $limpio = fn ($v) => $v === null ? null : (trim((string) preg_replace('/\s+/u', ' ', (string) $v)) ?: null);

        $this->merge([
            'codigo_cossmil' => $limpio(Str::upper(str_replace(' ', '', (string) $this->input('codigo_cossmil')))),
        ]);
    }

    public function rules(): array
    {
        /** @var BeneficiarioTitular|null $beneficiario */
        $beneficiario = $this->route('beneficiario');
        $reglas = $this->reglasPersona($beneficiario?->persona_id ?? $this->personaExistente()?->id);

        $reglas['parentesco_id'] = ['required', 'integer', Rule::exists('parentescos', 'id')];
        $reglas['codigo_cossmil'] = ['nullable', 'string', 'max:255'];
        $reglas['fecha_alta_coe'] = ['nullable', 'date', 'before_or_equal:today'];
        $reglas['observacion'] = ['nullable', 'string', 'max:2000'];

        if (! $this->nuevo()) {
            $reglas['estado_beneficiario'] = ['required', Rule::in(CatalogosCarnetizacion::ESTADOS_BENEFICIARIO_EDICION)];
        } else {
            $reglas['tipo_documento'] = ['nullable', Rule::in(array_keys(CatalogosCarnetizacion::TIPOS_DOCUMENTO))];
            $reglas['documento'] = ['nullable', 'file', 'mimes:'.GuardarDocumento::MIMES, 'max:'.GuardarDocumento::MAX_KB];
        }

        return $reglas;
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $existente = $this->personaExistente();
            $socio = $this->socio();

            if ($existente) {
                if ($existente->id === $socio->persona_id) {
                    $validator->errors()->add('ci', 'Este es el CI del propio socio titular.');
                } elseif (Str::ascii((string) $existente->paterno) !== Str::ascii((string) $this->input('paterno'))) {
                    $validator->errors()->add('ci', "Este CI ya está registrado a nombre de {$existente->nombre_completo}.");
                } elseif ($existente->beneficiario()->exists()) {
                    $validator->errors()->add('ci', "{$existente->nombre_completo} ya está registrado como beneficiario.");
                }
            }
        }];
    }

    public function attributes(): array
    {
        return $this->atributosPersona() + [
            'parentesco_id' => 'parentesco',
            'codigo_cossmil' => 'código COSSMIL',
            'fecha_alta_coe' => 'fecha de alta COE',
            'observacion' => 'observación',
            'estado_beneficiario' => 'estado',
            'tipo_documento' => 'tipo de documento',
            'documento' => 'documento',
        ];
    }

    public function messages(): array
    {
        return $this->mensajesPersona();
    }
}
