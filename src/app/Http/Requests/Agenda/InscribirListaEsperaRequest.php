<?php

namespace App\Http\Requests\Agenda;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InscribirListaEsperaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->rol === 'CLIENTE';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'servicio_id' => [
                'required',
                'integer',
                Rule::exists('servicios', 'id')->where('activo', true),
            ],
            'fecha_objetivo' => ['required', 'date', 'after_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'servicio_id.exists' => 'El servicio seleccionado no está disponible.',
            'fecha_objetivo.after_or_equal' => 'La fecha deseada debe ser hoy o posterior.',
        ];
    }
}
