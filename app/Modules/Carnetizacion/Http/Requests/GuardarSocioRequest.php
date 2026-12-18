<?php

namespace App\Modules\Carnetizacion\Http\Requests;

use App\Models\Persona;
use App\Models\SocioTitular;
use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GuardarSocioRequest extends FormRequest
{
    use ReglasPersona;

    private bool $buscoExistente = false;

    private ?Persona $personaExistenteCache = null;

    public function authorize(): bool
    {
        return $this->user()?->can('carnetizacion-editar') ?? false;
    }

    public function nuevo(): bool
    {
        return $this->route('socio') === null;
    }

    /**
     * Permite promover una Persona existente (ej. PARTICULAR registrado antes en Cajas)
     * a SOCIO TITULAR sin bloquear por CI duplicado.
     */
    public function personaExistente(): ?Persona
    {
        if (! $this->nuevo() || ! $this->input('ci')) {
            return null;
        }

        if (! $this->buscoExistente) {
            $this->buscoExistente = true;
            $this->personaExistenteCache = Persona::where('ci', $this->input('ci'))->first();
        }

        return $this->personaExistenteCache;
    }

    protected function prepareForValidation(): void
    {
        $this->prepararPersona();
        $limpio = fn ($v) => $v === null ? null : (trim((string) preg_replace('/\s+/u', ' ', (string) $v)) ?: null);

        $this->merge([
            'boleta_pago' => $limpio(Str::upper((string) $this->input('boleta_pago'))),
            'codigo_cossmil' => $limpio(Str::upper(str_replace(' ', '', (string) $this->input('codigo_cossmil')))),
            'situacion_actual' => $limpio(Str::upper((string) $this->input('situacion_actual'))),
            'destino' => $limpio(Str::upper((string) $this->input('destino'))),
            'direccion' => $limpio(Str::upper((string) $this->input('direccion'))),
        ]);
    }

    public function rules(): array
    {
        /** @var SocioTitular|null $socio */
        $socio = $this->route('socio');
        $ignorarPersonaId = $socio?->persona_id ?? $this->personaExistente()?->id;

        return $this->reglasPersona($ignorarPersonaId) + [
            'direccion' => ['nullable', 'string', 'max:255'],
            'boleta_pago' => ['required', 'string', 'max:50'],
            'codigo_cossmil' => ['required', 'string', 'max:50'],
            'grado_id' => ['nullable', 'integer', Rule::exists('grados', 'id')],
            'arma_id' => ['nullable', 'integer', Rule::exists('armas_especialidades', 'id')],
            'situacion_actual' => ['nullable', 'string', 'max:100'],
            'destino' => ['nullable', 'string', 'max:150'],
            'fecha_alta_ejercito' => ['nullable', 'date', 'before_or_equal:today'],
            'fecha_alta_coe' => ['nullable', 'date', 'before_or_equal:today'],
            'estado_socio' => ['required', Rule::in(CatalogosCarnetizacion::ESTADOS_SOCIO)],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $existente = $this->personaExistente();
            if (! $existente) {
                return;
            }

            if ($existente->socio()->exists()) {
                $validator->errors()->add('ci', "{$existente->nombre_completo} ya está registrado como socio titular.");
            } elseif ($existente->beneficiario()->exists()) {
                $validator->errors()->add('ci', "{$existente->nombre_completo} figura actualmente como beneficiario de otro socio.");
            } elseif (
                $existente->paterno
                && $this->input('paterno')
                && Str::ascii((string) $existente->paterno) !== Str::ascii((string) $this->input('paterno'))
            ) {
                $validator->errors()->add('ci', "Este CI ya está registrado a nombre de {$existente->nombre_completo}.");
            }
        }];
    }

    public function attributes(): array
    {
        return $this->atributosPersona() + [
            'direccion' => 'dirección',
            'boleta_pago' => 'boleta de pago',
            'codigo_cossmil' => 'código COSSMIL',
            'grado_id' => 'grado',
            'arma_id' => 'arma o especialidad',
            'situacion_actual' => 'situación actual',
            'destino' => 'destino / unidad',
            'fecha_alta_ejercito' => 'alta en el Ejército',
            'fecha_alta_coe' => 'alta en el COE',
            'estado_socio' => 'estado del socio',
        ];
    }

    public function messages(): array
    {
        return $this->mensajesPersona();
    }
}
