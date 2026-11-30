<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ExcepcionCalendarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $reglas = [
            'tipo' => ['required', 'in:CIERRE,APERTURA_EXTRA,HORARIO_ESPECIAL'],
            'fecha_desde' => ['required', 'date'],
            'fecha_hasta' => ['required', 'date', 'after_or_equal:fecha_desde'],
            'motivo' => ['nullable', 'string', 'max:255'],
            'profesional_id' => ['nullable', 'integer', 'exists:profesionales,id'],
        ];

        if ($this->input('tipo') !== 'CIERRE' || $this->filled('hora_inicio')) {
            $reglas['hora_inicio'] = ['required_with:hora_fin', 'nullable', 'date_format:H:i'];
            $reglas['hora_fin'] = ['required_with:hora_inicio', 'nullable', 'date_format:H:i', 'after:hora_inicio'];
        }

        return $reglas;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipo.required' => 'Selecciona el tipo de excepción.',
            'tipo.in' => 'El tipo de excepción no es válido.',
            'fecha_desde.required' => 'Indica la fecha de inicio.',
            'fecha_hasta.required' => 'Indica la fecha de término.',
            'fecha_hasta.after_or_equal' => 'La fecha de término no puede ser anterior a la de inicio.',
            'hora_fin.after' => 'La hora de término debe ser posterior a la de inicio.',
            'motivo.max' => 'El motivo no puede exceder los 255 caracteres.',
        ];
    }
}
