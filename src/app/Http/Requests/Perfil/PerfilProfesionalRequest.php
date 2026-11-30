<?php

namespace App\Http\Requests\Perfil;

use Illuminate\Foundation\Http\FormRequest;

class PerfilProfesionalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esProfesional() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'especialidad' => ['nullable', 'string', 'max:120'],
            'color_agenda' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'especialidad.max' => 'La especialidad no puede exceder los 120 caracteres.',
            'color_agenda.required' => 'Selecciona un color para tu agenda.',
            'color_agenda.regex' => 'El color debe estar en formato hexadecimal, por ejemplo #EC4899.',
        ];
    }
}
