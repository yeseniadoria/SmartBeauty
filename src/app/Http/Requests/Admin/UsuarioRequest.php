<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación de alta y edición de usuarios y especialistas — RF-01.
 */
class UsuarioRequest extends FormRequest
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
        $usuario = $this->route('usuario');
        $esCreacion = $usuario === null;

        return [
            'nombre' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique('usuarios', 'email')->ignore($usuario?->id),
            ],
            'rol' => ['required', Rule::in(['ADMIN', 'PROFESIONAL', 'CLIENTE'])],
            'password' => [$esCreacion ? 'required' : 'nullable', 'string', 'min:8', 'confirmed'],
            'activo' => ['required', 'boolean'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'especialidad' => ['nullable', 'required_if:rol,PROFESIONAL', 'string', 'max:120'],
            'color_agenda' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'puesto_id' => ['nullable', 'integer', 'exists:puestos,id'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'activo' => $this->boolean('activo'),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.max' => 'El nombre no puede superar los 120 caracteres.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'El correo electrónico no es válido.',
            'email.unique' => 'Ya existe un usuario con ese correo electrónico.',
            'rol.required' => 'Debes seleccionar un rol.',
            'rol.in' => 'El rol seleccionado no es válido.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de la contraseña no coincide.',
            'activo.required' => 'El estado del usuario es obligatorio.',
            'telefono.max' => 'El teléfono no puede superar los 20 caracteres.',
            'especialidad.required_if' => 'La especialidad es obligatoria para una especialista.',
            'especialidad.max' => 'La especialidad no puede superar los 120 caracteres.',
            'color_agenda.regex' => 'El color de agenda debe tener el formato #RRGGBB.',
        ];
    }
}
