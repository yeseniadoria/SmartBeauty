<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validación paramétrica de servicios — RF-02 / RN-03.
 *
 * Sirve tanto para el alta como para la edición del catálogo.
 */
class ServicioRequest extends FormRequest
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
            'descripcion' => ['nullable', 'string', 'max:255'],
            'precio_clp' => ['required', 'integer', 'min:0'],
            'duracion_min' => [
                'required',
                'integer',
                'min:15',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ((int) $value % 15 !== 0) {
                        $fail('La duración debe ser múltiplo de 15 minutos.');
                    }
                },
            ],
            'tipo_tecnica' => ['required', 'in:ESMALTADO,ACRILICO,OTRO'],
            'ciclo_retoque_dias' => ['nullable', 'integer', 'min:0'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del servicio es obligatorio.',
            'nombre.string' => 'El nombre del servicio debe ser texto.',
            'nombre.max' => 'El nombre no puede superar los 120 caracteres.',
            'descripcion.max' => 'La descripción no puede superar los 255 caracteres.',
            'precio_clp.required' => 'El precio en CLP es obligatorio.',
            'precio_clp.integer' => 'El precio debe ser un número entero.',
            'precio_clp.min' => 'El precio no puede ser negativo.',
            'duracion_min.required' => 'La duración es obligatoria.',
            'duracion_min.integer' => 'La duración debe ser un número entero de minutos.',
            'duracion_min.min' => 'La duración mínima es de 15 minutos.',
            'tipo_tecnica.required' => 'Debes seleccionar un tipo de técnica.',
            'tipo_tecnica.in' => 'El tipo de técnica seleccionado no es válido.',
            'ciclo_retoque_dias.integer' => 'El ciclo de retoque debe ser un número entero de días.',
            'ciclo_retoque_dias.min' => 'El ciclo de retoque no puede ser negativo.',
            'activo.boolean' => 'El estado del servicio no es válido.',
        ];
    }
}
