<?php

namespace Tests\Feature;

use App\Models\HorarioLaboral;
use App\Models\Profesional;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HorarioLaboralAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Profesional $profesional;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['rol' => 'ADMIN']);
        $usuarioProf = User::factory()->create(['rol' => 'PROFESIONAL']);
        $this->profesional = $usuarioProf->profesional()->create([
            'especialidad' => 'Nail Art',
            'color_agenda' => '#EC4899',
            'activo' => true,
        ]);
    }

    /** RN-22: la administradora accede al listado de horarios. */
    public function test_admin_can_see_the_schedule_list(): void
    {
        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.horarios.index'))
            ->assertOk()
            ->assertSee('Horarios laborales');
    }

    /** RN-22: solo la administradora gestiona horarios. */
    public function test_non_admin_cannot_access_schedules(): void
    {
        $cliente = User::factory()->create(['rol' => 'CLIENTE']);

        $this->actingAs($cliente)
            ->get(route('admin.horarios.index'))
            ->assertForbidden();
    }

    /** RN-22: se crea un bloque horario para una profesional. */
    public function test_admin_can_create_a_schedule_block(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.horarios.store'), [
                'profesional_id' => $this->profesional->id,
                'dia_semana' => 1,
                'hora_inicio' => '09:00',
                'hora_fin' => '13:00',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('horarios_laborales', [
            'profesional_id' => $this->profesional->id,
            'dia_semana' => 1,
            'hora_inicio' => '09:00',
            'hora_fin' => '13:00',
        ]);
    }

    /** RN-22: la hora de término debe ser posterior a la de inicio. */
    public function test_end_time_must_be_after_start_time(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.horarios.index'))
            ->post(route('admin.horarios.store'), [
                'profesional_id' => $this->profesional->id,
                'dia_semana' => 2,
                'hora_inicio' => '13:00',
                'hora_fin' => '09:00',
            ])
            ->assertSessionHasErrors('hora_fin');
    }

    /** RN-22: se actualiza un bloque horario. */
    public function test_admin_can_update_a_schedule_block(): void
    {
        $horario = HorarioLaboral::create([
            'profesional_id' => $this->profesional->id,
            'dia_semana' => 3,
            'hora_inicio' => '09:00:00',
            'hora_fin' => '13:00:00',
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.horarios.update', $horario), [
                'profesional_id' => $this->profesional->id,
                'dia_semana' => 4,
                'hora_inicio' => '14:00',
                'hora_fin' => '18:00',
            ])
            ->assertRedirect();

        $horario->refresh();
        $this->assertSame(4, $horario->dia_semana);
        $this->assertStringStartsWith('14:00', $horario->hora_inicio);
    }

    /** RN-22: se elimina un bloque horario. */
    public function test_admin_can_delete_a_schedule_block(): void
    {
        $horario = HorarioLaboral::create([
            'profesional_id' => $this->profesional->id,
            'dia_semana' => 5,
            'hora_inicio' => '09:00:00',
            'hora_fin' => '13:00:00',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.horarios.destroy', $horario))
            ->assertRedirect();

        $this->assertDatabaseMissing('horarios_laborales', ['id' => $horario->id]);
    }
}
