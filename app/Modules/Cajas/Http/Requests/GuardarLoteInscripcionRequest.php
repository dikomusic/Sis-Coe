<?php

namespace App\Modules\Cajas\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarLoteInscripcionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $factura = $this->input('numero_factura');
        $this->merge([
            'numero_factura' => is_string($factura) ? mb_strtoupper(trim($factura), 'UTF-8') : '',
        ]);
    }

    public function rules(): array
    {
        return [
            'numero_factura'                 => ['nullable', 'string', 'max:80'],
            'items'                          => ['required', 'array', 'min:1'],
            'items.*.persona_id'             => ['required', 'integer', 'exists:personas,id'],
            'items.*.horario_curso_id'       => ['required', 'integer', 'exists:horarios_cursos,id'],
            'items.*.tarifa_id'              => ['required', 'integer', 'exists:tarifas,id'],
            'items.*.fecha_inicio'           => ['required', 'date'],
            'items.*.fecha_fin'              => ['nullable', 'date', 'after_or_equal:items.*.fecha_inicio'],
            'items.*.importe_base'           => ['nullable', 'numeric', 'min:0'],
            'items.*.descuento_porcentaje'   => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.monto_descuento'        => ['nullable', 'numeric', 'min:0'],
            'items.*.importe_final'          => ['nullable', 'numeric', 'min:0'],
            'items.*.beneficio_aplicado'     => ['nullable', 'string', 'in:NORMAL,BENEFICIARIO,UEE,BECADO'],
            'items.*.exonerado_vigente'      => ['nullable', 'boolean'],
            'items.*.tipo_beneficio'         => ['nullable', 'string', 'max:50'],
            'items.*.motivo_descuento'       => ['nullable', 'string', 'max:255'],
            'items.*.autorizacion_descuento' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required'                    => 'No se proporcionaron alumnos en la bandeja para cobrar.',
            'items.min'                         => 'Debe seleccionar al menos un turno para registrar el cobro.',
            'items.*.persona_id.exists'         => 'Uno de los clientes seleccionados ya no existe en el sistema.',
            'items.*.horario_curso_id.exists'   => 'Uno de los horarios seleccionados no es válido.',
            'items.*.tarifa_id.exists'          => 'Una de las tarifas seleccionadas no es válida.',
            'items.*.fecha_fin.after_or_equal'  => 'La fecha de vencimiento no puede ser anterior a la fecha de inicio.',
        ];
    }
}
