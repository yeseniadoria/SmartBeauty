<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistroClienteTest extends TestCase
{
    use RefreshDatabase;

    /** RF-01: un visitante puede ver el formulario de registro público. */
    public function test_guest_can_see_the_registration_form(): void
    {
        $this->withoutVite()
            ->get(route('registro.create'))
            ->assertOk()
            ->assertSee('Crear cuenta');
    }

    /** RF-01: el registro crea un usuario CLIENTE, su fila en `clientes` y lo autentica. */
    public function test_guest_can_register_and_is_authenticated(): void
    {
        $respuesta = $this->post(route('registro.store'), [
            'nombre' => 'Camila Rojas',
            'email' => 'camila@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'telefono' => '+56 9 1234 5678',
        ]);

        $respuesta->assertRedirect(route('panel'));
        $this->assertAuthenticated();

        $usuario = User::where('email', 'camila@example.com')->first();
        $this->assertNotNull($usuario);
        $this->assertSame('CLIENTE', $usuario->rol);
        $this->assertTrue($usuario->activo);
        $this->assertTrue(Hash::check('password123', $usuario->password_hash));

        $this->assertDatabaseHas('clientes', ['usuario_id' => $usuario->id]);
        $this->assertNotNull($usuario->cliente->telefono_hash);
        $this->assertNotNull($usuario->cliente->telefono_cifrado);
    }

    /** RF-01: el teléfono es opcional. */
    public function test_registration_works_without_phone(): void
    {
        $this->post(route('registro.store'), [
            'nombre' => 'Sin Teléfono',
            'email' => 'sintel@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('panel'));

        $usuario = User::where('email', 'sintel@example.com')->firstOrFail();
        $this->assertNull($usuario->cliente->telefono_hash);
    }

    /** RF-01: no se permite registrar dos cuentas con el mismo correo. */
    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'ocupado@example.com']);

        $this->from(route('registro.create'))
            ->post(route('registro.store'), [
                'nombre' => 'Duplicada',
                'email' => 'ocupado@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('usuarios', 1);
    }

    /** RF-01: la confirmación de contraseña debe coincidir. */
    public function test_password_confirmation_must_match(): void
    {
        $this->from(route('registro.create'))
            ->post(route('registro.store'), [
                'nombre' => 'Desalineada',
                'email' => 'desalineada@example.com',
                'password' => 'password123',
                'password_confirmation' => 'otra-clave',
            ])
            ->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    /** RF-01: un usuario autenticado no accede al registro (middleware guest). */
    public function test_authenticated_user_is_redirected_from_registration(): void
    {
        $usuario = User::factory()->create(['rol' => 'CLIENTE']);

        $this->actingAs($usuario)
            ->get(route('registro.create'))
            ->assertRedirect(route('panel'));
    }
}
