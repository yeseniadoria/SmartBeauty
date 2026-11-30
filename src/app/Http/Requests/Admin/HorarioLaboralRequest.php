<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class HorarioLaboralRequest extends FormRequest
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
        return [
            'profesional_id' => ['required', 'integer', 'exists:profesionales,id'],
            'dia_semana' => ['required', 'integer', 'between:1,7'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'profesional_id.required' => 'Selecciona una especialista.',
            'profesional_id.exists' => 'La especialista seleccionada no existe.',
            'dia_semana.required' => 'Selecciona un día de la semana.',
            'dia_semana.between' => 'El día de la semana debe estar entre lunes (1) y domingo (7).',
            'hora_inicio.required' => 'Indica la hora de inicio.',
            'hora_inicio.date_format' => 'La hora de inicio debe tener formato HH:MM.',
            'hora_fin.required' => 'Indica la hora de término.',
            'hora_fin.date_format' => 'La hora de término debe tener formato HH:MM.',
            'hora_fin.after' => 'La hora de término debe ser posterior a la de inicio.',
        ];
    }
}
