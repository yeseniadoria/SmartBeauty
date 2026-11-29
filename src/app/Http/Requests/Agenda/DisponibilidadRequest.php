<?php

namespace App\Http\Requests\Agenda;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Consulta de disponibilidad — RF-03.
 */
class DisponibilidadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'servicio_id' => ['required', 'integer', Rule::exists('servicios', 'id')->where('activo', true)],
            'fecha' => ['required', 'date'],
            'adicionales' => ['nullable', 'array'],
            'adicionales.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'servicio_id.required' => 'Selecciona un servicio.',
            'servicio_id.exists' => 'El servicio seleccionado no está disponible.',
            'fecha.required' => 'Selecciona una fecha.',
            'fecha.date' => 'La fecha indicada no es válida.',
        ];
    }
}
