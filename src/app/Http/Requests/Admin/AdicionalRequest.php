<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validación paramétrica de adicionales — RF-02.
 */
class AdicionalRequest extends FormRequest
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
            'nombre' => ['required', 'string', 'max:120'],
            'tipo' => ['required', 'in:DISENO,RETIRO,OTRO'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del adicional es obligatorio.',
            'nombre.string' => 'El nombre del adicional debe ser texto.',
            'nombre.max' => 'El nombre no puede superar los 120 caracteres.',
            'tipo.required' => 'Debes seleccionar un tipo de adicional.',
            'tipo.in' => 'El tipo de adicional seleccionado no es válido.',
            'activo.boolean' => 'El estado del adicional no es válido.',
        ];
    }
}
