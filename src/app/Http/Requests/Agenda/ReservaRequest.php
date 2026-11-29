<?php

namespace App\Http\Requests\Agenda;

use App\Models\AdicionalServicio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Alta de una reserva por parte de una clienta — RF-03 / RN-24.
 */
class ReservaRequest extends FormRequest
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
            'profesional_id' => ['required', 'integer', Rule::exists('profesionales', 'id')->where('activo', true)],
            'inicio' => ['required', 'date', 'after:now'],
            'adicionales' => ['nullable', 'array'],
            'adicionales.*' => ['integer', 'distinct', Rule::exists('adicionales', 'id')->where('activo', true)],
        ];
    }

    /**
     * Valida que cada adicional seleccionado tenga precio definido para el
     * servicio elegido (RN-24); de lo contrario no aplica.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $adicionales = $this->input('adicionales', []);

            if (empty($adicionales) || ! $this->filled('servicio_id')) {
                return;
            }

            $servicioId = (int) $this->input('servicio_id');

            $aplicables = AdicionalServicio::where('servicio_id', $servicioId)
                ->whereIn('adicional_id', $adicionales)
                ->where('activo', true)
                ->pluck('adicional_id')
                ->all();

            if (array_diff($adicionales, $aplicables) !== []) {
                $validator->errors()->add(
                    'adicionales',
                    'Uno o más adicionales seleccionados no aplican al servicio elegido.',
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'servicio_id.required' => 'Selecciona un servicio.',
            'servicio_id.exists' => 'El servicio seleccionado no está disponible.',
            'profesional_id.required' => 'Selecciona una especialista disponible.',
            'profesional_id.exists' => 'La especialista seleccionada no está disponible.',
            'inicio.required' => 'Selecciona un horario disponible.',
            'inicio.after' => 'El horario seleccionado ya pasó.',
        ];
    }
}
