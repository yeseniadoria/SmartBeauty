<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsuarioAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['rol' => 'ADMIN']);
    }

    /** RF-01: la administradora accede al listado de usuarios. */
    public function test_admin_can_see_the_user_list(): void
    {
        User::factory()->create(['nombre' => 'Pamela Carter', 'rol' => 'PROFESIONAL']);

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.usuarios.index'))
            ->assertOk()
            ->assertSee('Usuarios y especialistas')
            ->assertSee('Pamela Carter');
    }

    /** RF-01: solo el rol ADMIN puede gestionar usuarios. */
    public function test_non_admin_cannot_access_user_management(): void
    {
        $cliente = User::factory()->create(['rol' => 'CLIENTE']);

        $this->actingAs($cliente)
            ->get(route('admin.usuarios.index'))
            ->assertForbidden();
    }

    /** RF-01: un visitante anónimo es redirigido al inicio de sesión. */
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.usuarios.index'))
            ->assertRedirect(route('login'));
    }

    /** RF-01: se crea un profesional con su fila de dominio. */
    public function test_admin_can_create_a_professional(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.usuarios.store'), [
                'nombre' => 'Nueva Especialista',
                'email' => 'especialista@example.com',
                'rol' => 'PROFESIONAL',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'activo' => 1,
                'especialidad' => 'Nail Art',
                'color_agenda' => '#EC4899',
            ])
            ->assertRedirect();

        $usuario = User::where('email', 'especialista@example.com')->firstOrFail();
        $this->assertSame('PROFESIONAL', $usuario->rol);
        $this->assertDatabaseHas('profesionales', [
            'usuario_id' => $usuario->id,
            'especialidad' => 'Nail Art',
        ]);
    }

    /** RF-01: se puede crear una administradora sin fila de perfil. */
    public function test_admin_can_create_an_administrator_without_profile(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.usuarios.store'), [
                'nombre' => 'Segunda Admin',
                'email' => 'admin2@example.com',
                'rol' => 'ADMIN',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'activo' => 1,
            ])
            ->assertRedirect();

        $usuario = User::where('email', 'admin2@example.com')->firstOrFail();
        $this->assertSame('ADMIN', $usuario->rol);
        $this->assertDatabaseMissing('profesionales', ['usuario_id' => $usuario->id]);
        $this->assertDatabaseMissing('clientes', ['usuario_id' => $usuario->id]);
    }

    /** RF-01: al crear un profesional sin especialidad la validación falla. */
    public function test_especialidad_is_required_for_professionals(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.usuarios.index'))
            ->post(route('admin.usuarios.store'), [
                'nombre' => 'Sin Especialidad',
                'email' => 'sin-esp@example.com',
                'rol' => 'PROFESIONAL',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'activo' => 1,
            ])
            ->assertSessionHasErrors('especialidad');
    }

    /** RF-01: al cambiar de rol se sincronizan las filas de perfil. */
    public function test_changing_role_syncs_the_profile_rows(): void
    {
        $usuario = User::factory()->create(['rol' => 'PROFESIONAL']);
        $usuario->profesional()->create([
            'especialidad' => 'Uñas acrílicas',
            'color_agenda' => '#EC4899',
            'activo' => true,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.usuarios.update', $usuario), [
                'nombre' => $usuario->nombre,
                'email' => $usuario->email,
                'rol' => 'CLIENTE',
                'activo' => 1,
            ])
            ->assertRedirect();

        $usuario->refresh();
        $this->assertSame('CLIENTE', $usuario->rol);
        $this->assertDatabaseMissing('profesionales', ['usuario_id' => $usuario->id]);
        $this->assertDatabaseHas('clientes', ['usuario_id' => $usuario->id]);
    }

    /** RF-01: la administradora no puede quitarse el rol ADMIN a sí misma. */
    public function test_admin_cannot_remove_own_admin_role(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.usuarios.index'))
            ->put(route('admin.usuarios.update', $this->admin), [
                'nombre' => $this->admin->nombre,
                'email' => $this->admin->email,
                'rol' => 'CLIENTE',
                'activo' => 1,
            ])
            ->assertSessionHasErrors('rol');

        $this->assertSame('ADMIN', $this->admin->fresh()->rol);
    }

    /** RF-01: la administradora no puede deshabilitar su propia cuenta. */
    public function test_admin_cannot_disable_own_account(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.usuarios.index'))
            ->patch(route('admin.usuarios.deshabilitar', $this->admin))
            ->assertSessionHasErrors('usuario');

        $this->assertTrue($this->admin->fresh()->activo);
    }

    /** RF-01: se puede deshabilitar y rehabilitar a otro usuario. */
    public function test_admin_can_disable_and_enable_another_user(): void
    {
        $usuario = User::factory()->create(['rol' => 'CLIENTE']);

        $this->actingAs($this->admin)
            ->patch(route('admin.usuarios.deshabilitar', $usuario))
            ->assertRedirect();

        $this->assertFalse($usuario->fresh()->activo);

        $this->actingAs($this->admin)
            ->patch(route('admin.usuarios.habilitar', $usuario))
            ->assertRedirect();

        $this->assertTrue($usuario->fresh()->activo);
    }

    /** RF-01: deshabilitar un profesional también marca su fila como inactiva. */
    public function test_disabling_a_professional_deactivates_the_profile_row(): void
    {
        $usuario = User::factory()->create(['rol' => 'PROFESIONAL']);
        $profesional = $usuario->profesional()->create([
            'especialidad' => 'Manicure',
            'color_agenda' => '#EC4899',
            'activo' => true,
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.usuarios.deshabilitar', $usuario))
            ->assertRedirect();

        $this->assertFalse($profesional->fresh()->activo);
    }
}
