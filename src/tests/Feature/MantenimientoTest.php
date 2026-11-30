<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MantenimientoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['rol' => 'ADMIN']);
    }

    public function test_admin_can_view_maintenance_page(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.mantenimiento.index'))
            ->assertOk()
            ->assertSee('Mantenimiento y estado del sistema')
            ->assertSee('Cola de trabajos')
            ->assertSee('Información del sistema');
    }

    public function test_maintenance_shows_system_info(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.mantenimiento.index'))
            ->assertOk()
            ->assertSee('PHP')
            ->assertSee('Laravel')
            ->assertSee('Base de datos');
    }

    public function test_maintenance_shows_empty_queue_status(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.mantenimiento.index'))
            ->assertOk()
            ->assertSee('sin trabajos pendientes');
    }

    public function test_client_cannot_access_maintenance(): void
    {
        $cliente = User::factory()->create(['rol' => 'CLIENTE']);

        $this->actingAs($cliente)
            ->get(route('admin.mantenimiento.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.mantenimiento.index'))
            ->assertRedirect(route('login'));
    }
}
