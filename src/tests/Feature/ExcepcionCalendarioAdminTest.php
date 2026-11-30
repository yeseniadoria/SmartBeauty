<?php

namespace Tests\Feature;

use App\Models\ExcepcionCalendario;
use App\Models\Profesional;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExcepcionCalendarioAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['rol' => 'ADMIN']);
    }

    /** RN-22: la administradora accede al listado de excepciones. */
    public function test_admin_can_see_the_exception_list(): void
    {
        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.excepciones.index'))
            ->assertOk()
            ->assertSee('Excepciones de calendario');
    }

    /** RN-22: solo la administradora gestiona excepciones. */
    public function test_non_admin_cannot_access_exceptions(): void
    {
        $cliente = User::factory()->create(['rol' => 'CLIENTE']);

        $this->actingAs($cliente)
            ->get(route('admin.excepciones.index'))
            ->assertForbidden();
    }

    /** RN-22: se crea un cierre global del día. */
    public function test_admin_can_create_a_global_closure(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.excepciones.store'), [
                'tipo' => 'CIERRE',
                'fecha_desde' => '2026-12-25',
                'fecha_hasta' => '2026-12-25',
                'motivo' => 'Navidad',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('excepciones_calendario', [
            'tipo' => 'CIERRE',
            'profesional_id' => null,
            'motivo' => 'Navidad',
        ]);
    }

    /** RN-22: se crea una apertura extra con horario para una profesional. */
    public function test_admin_can_create_an_extra_opening_for_a_professional(): void
    {
        $usuarioProf = User::factory()->create(['rol' => 'PROFESIONAL']);
        $profesional = $usuarioProf->profesional()->create([
            'especialidad' => 'Manicure',
            'color_agenda' => '#8B5CF6',
            'activo' => true,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.excepciones.store'), [
                'tipo' => 'APERTURA_EXTRA',
                'fecha_desde' => '2026-11-15',
                'fecha_hasta' => '2026-11-15',
                'hora_inicio' => '20:00',
                'hora_fin' => '22:00',
                'profesional_id' => $profesional->id,
                'motivo' => 'Evento especial',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('excepciones_calendario', [
            'tipo' => 'APERTURA_EXTRA',
            'profesional_id' => $profesional->id,
        ]);
    }

    /** RN-22: la fecha de término no puede ser anterior a la de inicio. */
    public function test_end_date_must_be_after_start_date(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.excepciones.index'))
            ->post(route('admin.excepciones.store'), [
                'tipo' => 'CIERRE',
                'fecha_desde' => '2026-12-25',
                'fecha_hasta' => '2026-12-24',
            ])
            ->assertSessionHasErrors('fecha_hasta');
    }

    /** RN-22: se desactiva y reactivar una excepción. */
    public function test_admin_can_toggle_exception_status(): void
    {
        $excepcion = ExcepcionCalendario::create([
            'tipo' => 'CIERRE',
            'fecha_desde' => '2026-12-31',
            'fecha_hasta' => '2026-12-31',
            'motivo' => 'Fin de año',
            'activo' => true,
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.excepciones.deshabilitar', $excepcion))
            ->assertRedirect();

        $this->assertFalse($excepcion->fresh()->activo);

        $this->actingAs($this->admin)
            ->patch(route('admin.excepciones.habilitar', $excepcion))
            ->assertRedirect();

        $this->assertTrue($excepcion->fresh()->activo);
    }
}
