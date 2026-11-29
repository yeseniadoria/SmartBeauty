<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación paramétrica de puestos físicos — RF-02.
 */
class PuestoRequest extends FormRequest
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
        $puesto = $this->route('puesto');

        return [
            'codigo' => [
                'required',
                'string',
                'max:20',
                Rule::unique('puestos', 'codigo')->ignore($puesto?->id),
            ],
            'nombre' => ['required', 'string', 'max:80'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'codigo.required' => 'El código del puesto es obligatorio.',
            'codigo.string' => 'El código del puesto debe ser texto.',
            'codigo.max' => 'El código no puede superar los 20 caracteres.',
            'codigo.unique' => 'Ya existe un puesto con ese código.',
            'nombre.required' => 'El nombre del puesto es obligatorio.',
            'nombre.string' => 'El nombre del puesto debe ser texto.',
            'nombre.max' => 'El nombre no puede superar los 80 caracteres.',
            'activo.boolean' => 'El estado del puesto no es válido.',
        ];
    }
}
