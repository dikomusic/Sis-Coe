<?php

namespace App\Modules\Cajas\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarReprogramacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tarjeta_inscripcion_id'  => 'required|integer|exists:tarjetas_inscripcion,id',
            'tipo_reprogramacion'     => 'required|in:EXTENSION_FECHA,CAMBIO_TITULAR_HORARIO,CAMBIO_HORARIO_DOCENTE',
            'nueva_fecha_vencimiento' => 'nullable|required_if:tipo_reprogramacion,EXTENSION_FECHA|date',
            'nuevo_titular_id'        => 'nullable|required_if:tipo_reprogramacion,CAMBIO_TITULAR_HORARIO|integer|exists:personas,id',
            'nuevo_horario_id'        => 'nullable|required_if:tipo_reprogramacion,CAMBIO_TITULAR_HORARIO,CAMBIO_HORARIO_DOCENTE|integer|exists:horarios_cursos,id',
            'hoja_ruta'               => 'nullable|required_if:tipo_reprogramacion,EXTENSION_FECHA|string|max:100',
            'evidencia'               => 'nullable|required_if:tipo_reprogramacion,EXTENSION_FECHA|file|mimes:pdf,jpg,jpeg,png,webp|max:5120',
            'motivo'                  => 'nullable|required_if:tipo_reprogramacion,EXTENSION_FECHA,CAMBIO_TITULAR_HORARIO|string|min:4|max:255',
            'autorizado_por'          => 'nullable|required_if:tipo_reprogramacion,EXTENSION_FECHA|string|max:150',
        ];
    }

    public function messages(): array
    {
        return [
            'tarjeta_inscripcion_id.required'     => 'Debe seleccionar la tarjeta a reprogramar.',
            'hoja_ruta.required_if'               => 'Para extensión de vigencia, el N° de Hoja de Ruta aprobada por Gerencia es obligatorio.',
            'evidencia.required_if'               => 'Para extensión de vigencia, debe adjuntar la evidencia o justificante (Foto o PDF).',
            'evidencia.mimes'                     => 'La evidencia debe ser PDF o imagen (JPG, PNG, WEBP).',
            'nueva_fecha_vencimiento.required_if' => 'Indique la nueva fecha de vencimiento.',
            'nuevo_titular_id.required_if'        => 'Seleccione al nuevo titular que tomará las clases.',
            'nuevo_horario_id.required_if'        => 'Seleccione el nuevo horario y profesor.',
            'motivo.required_if'                  => 'El motivo es obligatorio para esta operación.',
        ];
    }
}
