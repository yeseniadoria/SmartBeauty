<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CambiarContrasenaTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = User::factory()->create([
            'rol' => 'CLIENTE',
            'password_hash' => Hash::make('Antigua123!'),
        ]);
    }

    /** El formulario de cambio de contraseña es accesible para usuarios autenticados. */
    public function test_authenticated_user_can_see_change_password_form(): void
    {
        $this->withoutVite()
            ->actingAs($this->usuario)
            ->get(route('perfil.contrasena.edit'))
            ->assertOk()
            ->assertSee('Cambiar contraseña');
    }

    /** Un invitado no puede acceder al formulario (redirige al login). */
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('perfil.contrasena.edit'))
            ->assertRedirect(route('login'));
    }

    /** La contraseña se actualiza cuando los datos son válidos. */
    public function test_user_can_change_its_own_password(): void
    {
        $this->actingAs($this->usuario)
            ->put(route('perfil.contrasena.update'), [
                'contrasena_actual' => 'Antigua123!',
                'contrasena' => 'Nueva1234!',
                'contrasena_confirmation' => 'Nueva1234!',
            ])
            ->assertRedirect(route('perfil.contrasena.edit'))
            ->assertSessionHas('status', 'Contraseña actualizada correctamente.');

        $this->usuario->refresh();
        $this->assertTrue(Hash::check('Nueva1234!', $this->usuario->password_hash));
    }

    /** La contraseña actual incorrecta no permite el cambio. */
    public function test_wrong_current_password_is_rejected(): void
    {
        $this->actingAs($this->usuario)
            ->put(route('perfil.contrasena.update'), [
                'contrasena_actual' => 'Incorrecta1!',
                'contrasena' => 'Nueva1234!',
                'contrasena_confirmation' => 'Nueva1234!',
            ])
            ->assertSessionHasErrors('contrasena_actual');

        $this->usuario->refresh();
        $this->assertTrue(Hash::check('Antigua123!', $this->usuario->password_hash));
    }

    /** La nueva contraseña debe tener al menos 8 caracteres. */
    public function test_new_password_must_be_at_least_eight_characters(): void
    {
        $this->actingAs($this->usuario)
            ->put(route('perfil.contrasena.update'), [
                'contrasena_actual' => 'Antigua123!',
                'contrasena' => 'Corta1!',
                'contrasena_confirmation' => 'Corta1!',
            ])
            ->assertSessionHasErrors('contrasena');

        $this->usuario->refresh();
        $this->assertTrue(Hash::check('Antigua123!', $this->usuario->password_hash));
    }

    /** La confirmación debe coincidir con la nueva contraseña. */
    public function test_new_password_confirmation_must_match(): void
    {
        $this->actingAs($this->usuario)
            ->put(route('perfil.contrasena.update'), [
                'contrasena_actual' => 'Antigua123!',
                'contrasena' => 'Nueva1234!',
                'contrasena_confirmation' => 'NoCoincide1!',
            ])
            ->assertSessionHasErrors('contrasena');

        $this->usuario->refresh();
        $this->assertTrue(Hash::check('Antigua123!', $this->usuario->password_hash));
    }

    /** Todos los roles pueden cambiar su contraseña (verificación con ADMIN y PROFESIONAL). */
    public function test_admin_and_professional_can_change_their_password(): void
    {
        foreach (['ADMIN', 'PROFESIONAL'] as $rol) {
            $user = User::factory()->create([
                'rol' => $rol,
                'password_hash' => Hash::make('Original1!'),
            ]);

            $this->actingAs($user)
                ->put(route('perfil.contrasena.update'), [
                    'contrasena_actual' => 'Original1!',
                    'contrasena' => 'Cambiada99!',
                    'contrasena_confirmation' => 'Cambiada99!',
                ])
                ->assertRedirect(route('perfil.contrasena.edit'));

            $user->refresh();
            $this->assertTrue(Hash::check('Cambiada99!', $user->password_hash));
        }
    }
}
