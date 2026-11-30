<?php

namespace App\Http\Requests\Perfil;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Validator;

/**
 * Validación del cambio de contraseña propio del usuario autenticado.
 */
class CambiarContrasenaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'contrasena_actual' => ['required', 'string'],
            'contrasena' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contrasena_actual.required' => 'Debes ingresar tu contraseña actual.',
            'contrasena.required' => 'La nueva contraseña es obligatoria.',
            'contrasena.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'contrasena.confirmed' => 'La confirmación de la contraseña no coincide.',
        ];
    }

    /**
     * Valida que la contraseña actual ingresada coincida con la del usuario.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $usuario = $this->user();

            if ($usuario === null) {
                return;
            }

            $actual = (string) $this->input('contrasena_actual');

            if ($actual === '' || ! Hash::check($actual, $usuario->password_hash)) {
                $validator->errors()->add('contrasena_actual', 'La contraseña actual es incorrecta.');
            }
        });
    }
}
