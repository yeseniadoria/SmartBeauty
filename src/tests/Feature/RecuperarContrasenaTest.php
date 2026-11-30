<?php

namespace Tests\Feature;

use App\Jobs\EnviarRestablecimientoContrasena;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class RecuperarContrasenaTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = User::factory()->create([
            'email' => 'cliente@demo.cl',
            'rol' => 'CLIENTE',
            'password_hash' => Hash::make('Antigua123!'),
        ]);
    }

    /** El formulario de recuperación es accesible. */
    public function test_forgot_password_form_is_accessible(): void
    {
        $this->withoutVite()
            ->get(route('password.request'))
            ->assertOk()
            ->assertSee('Recuperar contraseña');
    }

    /** Al solicitar recuperación con un correo registrado se despacha el envío de correo. */
    public function test_requesting_reset_for_existing_email_dispatches_job(): void
    {
        Queue::fake();

        $this->post(route('password.email'), ['email' => 'cliente@demo.cl'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');

        Queue::assertPushed(EnviarRestablecimientoContrasena::class);
    }

    /** Un correo no registrado no revela su ausencia (no despacha job, mismo mensaje). */
    public function test_requesting_reset_for_unknown_email_does_not_dispatch_job(): void
    {
        Queue::fake();

        $this->post(route('password.email'), ['email' => 'inexistente@demo.cl'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');

        Queue::assertNotPushed(EnviarRestablecimientoContrasena::class);
    }

    /** El correo debe tener formato válido. */
    public function test_invalid_email_is_rejected(): void
    {
        Queue::fake();

        $this->post(route('password.email'), ['email' => 'no-es-un-correo'])
            ->assertSessionHasErrors('email');

        Queue::assertNotPushed(EnviarRestablecimientoContrasena::class);
    }

    /** Un enlace firmado válido muestra el formulario de nueva contraseña. */
    public function test_valid_signed_link_shows_reset_form(): void
    {
        $url = URL::temporarySignedRoute(
            'password.reset',
            now()->addHour(),
            ['id' => $this->usuario->id],
        );

        $this->withoutVite()
            ->get($url)
            ->assertOk()
            ->assertSee('Nueva contraseña');
    }

    /** Un enlace con firma inválida redirige al formulario de solicitud. */
    public function test_invalid_signed_link_is_rejected(): void
    {
        $this->get(route('password.reset', ['id' => $this->usuario->id]).'?signature=falsa')
            ->assertRedirect(route('password.request'));
    }

    /** Al enviar una contraseña válida se actualiza el hash. */
    public function test_reset_updates_password_hash(): void
    {
        $url = URL::temporarySignedRoute(
            'password.reset',
            now()->addHour(),
            ['id' => $this->usuario->id],
        );

        $this->post($url, [
            'id' => $this->usuario->id,
            'contrasena' => 'Nueva1234!',
            'contrasena_confirmation' => 'Nueva1234!',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Contraseña actualizada. Ahora puedes iniciar sesión.');

        $this->usuario->refresh();
        $this->assertTrue(Hash::check('Nueva1234!', $this->usuario->password_hash));
    }

    /** La nueva contraseña debe tener al menos 8 caracteres. */
    public function test_new_password_must_be_at_least_eight_characters(): void
    {
        $url = URL::temporarySignedRoute(
            'password.reset',
            now()->addHour(),
            ['id' => $this->usuario->id],
        );

        $this->from($url)
            ->post($url, [
                'id' => $this->usuario->id,
                'contrasena' => 'Corta1!',
                'contrasena_confirmation' => 'Corta1!',
            ])
            ->assertSessionHasErrors('contrasena');

        $this->usuario->refresh();
        $this->assertTrue(Hash::check('Antigua123!', $this->usuario->password_hash));
    }

    /** La confirmación debe coincidir con la nueva contraseña. */
    public function test_password_confirmation_must_match(): void
    {
        $url = URL::temporarySignedRoute(
            'password.reset',
            now()->addHour(),
            ['id' => $this->usuario->id],
        );

        $this->from($url)
            ->post($url, [
                'id' => $this->usuario->id,
                'contrasena' => 'Nueva1234!',
                'contrasena_confirmation' => 'NoCoincide1!',
            ])
            ->assertSessionHasErrors('contrasena');

        $this->usuario->refresh();
        $this->assertTrue(Hash::check('Antigua123!', $this->usuario->password_hash));
    }

    /** Un enlace expirado no permite restablecer la contraseña. */
    public function test_expired_link_is_rejected(): void
    {
        $url = URL::temporarySignedRoute(
            'password.reset',
            now()->subMinute(), // ya expiró
            ['id' => $this->usuario->id],
        );

        $this->post($url, [
            'id' => $this->usuario->id,
            'contrasena' => 'Nueva1234!',
            'contrasena_confirmation' => 'Nueva1234!',
        ])
            ->assertRedirect(route('password.request'));

        $this->usuario->refresh();
        $this->assertTrue(Hash::check('Antigua123!', $this->usuario->password_hash));
    }
}
