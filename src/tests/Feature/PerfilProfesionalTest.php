<?php

namespace Tests\Feature;

use App\Models\Profesional;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerfilProfesionalTest extends TestCase
{
    use RefreshDatabase;

    private User $profesional;

    protected function setUp(): void
    {
        parent::setUp();

        $this->profesional = User::factory()->create(['rol' => 'PROFESIONAL']);
        $this->profesional->profesional()->create([
            'especialidad' => 'Nail Art',
            'color_agenda' => '#EC4899',
            'activo' => true,
        ]);
    }

    /** RF-01: el especialista accede a su perfil. */
    public function test_professional_can_see_own_profile(): void
    {
        $this->withoutVite()
            ->actingAs($this->profesional)
            ->get(route('perfil.edit'))
            ->assertOk()
            ->assertSee('Mi perfil');
    }

    /** RF-01: el especialista actualiza el color de su agenda. */
    public function test_professional_can_update_agenda_color(): void
    {
        $this->actingAs($this->profesional)
            ->put(route('perfil.update'), [
                'color_agenda' => '#0EA5E9',
                'especialidad' => 'Nail Art',
            ])
            ->assertRedirect(route('perfil.edit'));

        $this->assertSame(
            '#0EA5E9',
            $this->profesional->profesional()->first()->color_agenda
        );
    }

    /** RF-01: el especialista también puede actualizar su especialidad. */
    public function test_professional_can_update_specialty(): void
    {
        $this->actingAs($this->profesional)
            ->put(route('perfil.update'), [
                'color_agenda' => '#EC4899',
                'especialidad' => 'Uñas esculpidas',
            ])
            ->assertRedirect(route('perfil.edit'));

        $this->assertSame(
            'Uñas esculpidas',
            $this->profesional->profesional()->first()->especialidad
        );
    }

    /** RF-01: un color con formato inválido es rechazado. */
    public function test_invalid_color_is_rejected(): void
    {
        $this->actingAs($this->profesional)
            ->from(route('perfil.edit'))
            ->put(route('perfil.update'), ['color_agenda' => 'azul'])
            ->assertSessionHasErrors('color_agenda');

        $this->assertSame(
            '#EC4899',
            $this->profesional->profesional()->first()->color_agenda
        );
    }

    /** RF-01: solo el rol PROFESIONAL entra al perfil propio. */
    public function test_client_cannot_access_professional_profile(): void
    {
        $cliente = User::factory()->create(['rol' => 'CLIENTE']);

        $this->actingAs($cliente)
            ->get(route('perfil.edit'))
            ->assertForbidden();
    }

    /** RF-01: un visitante anónimo es redirigido al inicio de sesión. */
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('perfil.edit'))
            ->assertRedirect(route('login'));
    }
}
