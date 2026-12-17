<?php

namespace App\Modules\Carnetizacion\Http\Requests;

use App\Modules\Carnetizacion\Support\CatalogosCarnetizacion;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validación compartida para campos de la tabla `personas` en Carnetización.
 */
trait ReglasPersona
{
    /** @return array<string, mixed> */
    protected function reglasPersona(?int $ignorarPersonaId = null): array
    {
        return [
            'ci' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('personas', 'ci')->ignore($ignorarPersonaId),
            ],
            'complemento' => ['nullable', 'string', 'max:10'],
            'paterno' => ['nullable', 'required_without:materno', 'string', 'max:100'],
            'materno' => ['nullable', 'string', 'max:100'],
            'nombres' => ['required', 'string', 'max:150'],
            'fecha_nacimiento' => ['nullable', 'date', 'after:1900-01-01', 'before_or_equal:today'],
            'genero' => ['nullable', Rule::in(['M', 'F'])],
            'tipo_sangre' => ['nullable', Rule::in(CatalogosCarnetizacion::GRUPOS_SANGUINEOS)],
            'telf_cel' => ['nullable', 'string', 'max:50'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:4096'],
        ];
    }

    protected function prepararPersona(): void
    {
        $limpio = fn ($v) => $v === null ? null : (trim((string) preg_replace('/\s+/u', ' ', (string) $v)) ?: null);

        $ciRaw = $limpio(Str::upper((string) $this->input('ci')));
        if ($ciRaw !== null && in_array($ciRaw, ['SN', 'S/N', 'S/CI', 'SIN CI', '-', '0', 'N/A'], true)) {
            $ciRaw = null;
        }

        $this->merge([
            'ci' => $ciRaw,
            'complemento' => $limpio(Str::upper(str_replace(['-', ' '], '', (string) $this->input('complemento')))),
            'paterno' => $limpio(Str::upper((string) $this->input('paterno'))),
            'materno' => $limpio(Str::upper((string) $this->input('materno'))),
            'nombres' => $limpio(Str::upper((string) $this->input('nombres'))),
            'telf_cel' => $limpio($this->input('telf_cel')),
        ]);
    }

    /** @return array<string, string> */
    protected function atributosPersona(): array
    {
        return [
            'ci' => 'cédula de identidad',
            'complemento' => 'complemento',
            'paterno' => 'apellido paterno',
            'materno' => 'apellido materno',
            'nombres' => 'nombres',
            'fecha_nacimiento' => 'fecha de nacimiento',
            'genero' => 'género',
            'tipo_sangre' => 'grupo sanguíneo',
            'telf_cel' => 'teléfono / celular',
            'foto' => 'fotografía',
        ];
    }

    /** @return array<string, string> */
    protected function mensajesPersona(): array
    {
        return [
            'ci.unique' => 'Ya existe una persona registrada con esta cédula de identidad.',
            'paterno.required_without' => 'Escriba al menos un apellido (paterno o materno).',
        ];
    }
}
