<?php

namespace Tests\Feature;

use App\Models\CicloRetoque;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AtencionTest extends TestCase
{
    use RefreshDatabase;

    private User $usuarioProfesional;

    private Profesional $profesional;

    private Cliente $cliente;

    private Servicio $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-30 10:00:00');

        $usuarioCliente = User::factory()->create(['rol' => 'CLIENTE']);
        $this->cliente = Cliente::create(['usuario_id' => $usuarioCliente->id]);

        $this->usuarioProfesional = User::factory()->create(['rol' => 'PROFESIONAL']);
        $this->profesional = Profesional::create(['usuario_id' => $this->usuarioProfesional->id]);

        $this->servicio = Servicio::create([
            'nombre' => 'Esmaltado de prueba',
            'precio_clp' => 15000,
            'duracion_min' => 60,
            'tipo_tecnica' => 'ESMALTADO',
            'ciclo_retoque_dias' => 21,
            'activo' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** CONFIRMADA → EN_ATENCION. */
    public function test_professional_starts_a_confirmed_appointment(): void
    {
        $cita = $this->crearCita(Cita::ESTADO_CONFIRMADA);

        $this->iniciar($cita)
            ->assertRedirect(route('agenda.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_EN_ATENCION,
        ]);
    }

    /** No se puede iniciar una cita pendiente de confirmación. */
    public function test_cannot_start_an_unconfirmed_appointment(): void
    {
        $cita = $this->crearCita(Cita::ESTADO_PENDIENTE_CONFIRMACION);

        $this->iniciar($cita)->assertSessionHasErrors('atencion');

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_PENDIENTE_CONFIRMACION,
        ]);
    }

    /** EN_ATENCION → FINALIZADA y se proyecta el ciclo de retoque (RF-06, RN-15). */
    public function test_finishing_creates_the_retouch_cycle(): void
    {
        $cita = $this->crearCita(Cita::ESTADO_EN_ATENCION);

        $this->finalizar($cita)
            ->assertRedirect(route('agenda.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_FINALIZADA,
        ]);

        $this->assertDatabaseHas('ciclos_retoque', [
            'cita_id' => $cita->id,
            'cliente_id' => $this->cliente->id,
            'estado' => CicloRetoque::ESTADO_PENDIENTE_RECORDATORIO,
        ]);
    }

    /** Un servicio sin ciclo de retoque finaliza sin proyectar ciclo (RN-15). */
    public function test_finishing_without_retouch_cycle_does_not_create_a_record(): void
    {
        $this->servicio->update(['ciclo_retoque_dias' => null]);
        $cita = $this->crearCita(Cita::ESTADO_EN_ATENCION);

        $this->finalizar($cita)->assertSessionHas('status');

        $this->assertDatabaseCount('ciclos_retoque', 0);
    }

    /** No se puede finalizar una cita que no está en atención. */
    public function test_cannot_finish_an_appointment_that_is_not_in_progress(): void
    {
        $cita = $this->crearCita(Cita::ESTADO_CONFIRMADA);

        $this->finalizar($cita)->assertSessionHasErrors('atencion');

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_CONFIRMADA,
        ]);
        $this->assertDatabaseCount('ciclos_retoque', 0);
    }

    /** NO_SHOW registra un incidente de inasistencia (RF-08). */
    public function test_marking_no_show_registers_an_incident(): void
    {
        $cita = $this->crearCita(Cita::ESTADO_CONFIRMADA);

        $this->noShow($cita)
            ->assertRedirect(route('agenda.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_NO_SHOW,
        ]);

        $this->assertDatabaseHas('registro_incidentes', [
            'tipo' => 'INASISTENCIA',
            'entidad_ref_tipo' => 'CITA',
            'entidad_ref_id' => $cita->id,
            'usuario_id' => $this->usuarioProfesional->id,
        ]);
    }

    /** No se puede marcar inasistencia de una cita ya finalizada. */
    public function test_cannot_mark_no_show_on_a_finished_appointment(): void
    {
        $cita = $this->crearCita(Cita::ESTADO_FINALIZADA);

        $this->noShow($cita)->assertSessionHasErrors('atencion');

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_FINALIZADA,
        ]);
        $this->assertDatabaseCount('registro_incidentes', 0);
    }

    /** Una profesional no puede operar la cita de otra. */
    public function test_professional_cannot_operate_another_professionals_appointment(): void
    {
        $cita = $this->crearCita(Cita::ESTADO_CONFIRMADA);

        $otroUsuario = User::factory()->create(['rol' => 'PROFESIONAL']);
        Profesional::create(['usuario_id' => $otroUsuario->id]);

        $this->actingAs($otroUsuario)
            ->post(route('atenciones.iniciar', $cita))
            ->assertForbidden();

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_CONFIRMADA,
        ]);
    }

    /** El rol CLIENTE no accede a los endpoints de atención. */
    public function test_client_role_cannot_use_attention_endpoints(): void
    {
        $cita = $this->crearCita(Cita::ESTADO_CONFIRMADA);
        $usuarioCliente = User::factory()->create(['rol' => 'CLIENTE']);

        $this->actingAs($usuarioCliente)
            ->post(route('atenciones.iniciar', $cita))
            ->assertForbidden();
    }

    /** Invitado → login. */
    public function test_guest_is_redirected_to_login(): void
    {
        $cita = $this->crearCita(Cita::ESTADO_CONFIRMADA);

        $this->post(route('atenciones.iniciar', $cita))
            ->assertRedirect(route('login'));
    }

    /** La agenda muestra la acción "Iniciar" para las citas confirmadas. */
    public function test_agenda_shows_start_action_for_a_confirmed_appointment(): void
    {
        $cita = $this->crearCita(Cita::ESTADO_CONFIRMADA);

        $this->withoutVite()
            ->actingAs($this->usuarioProfesional)
            ->get(route('agenda.index'))
            ->assertOk()
            ->assertSee('Iniciar')
            ->assertSee(route('atenciones.iniciar', $cita));
    }

    private function crearCita(string $estado): Cita
    {
        $inicio = now()->copy()->setTime(11, 0);

        return Cita::create([
            'uuid' => (string) Str::uuid(),
            'cliente_id' => $this->cliente->id,
            'profesional_id' => $this->profesional->id,
            'servicio_id' => $this->servicio->id,
            'precio_total_clp' => 15000,
            'fecha_inicio' => $inicio,
            'fecha_fin' => $inicio->copy()->addHour(),
            'estado' => $estado,
        ]);
    }

    private function iniciar(Cita $cita): TestResponse
    {
        return $this->actingAs($this->usuarioProfesional)->post(route('atenciones.iniciar', $cita));
    }

    private function finalizar(Cita $cita): TestResponse
    {
        return $this->actingAs($this->usuarioProfesional)->post(route('atenciones.finalizar', $cita));
    }

    private function noShow(Cita $cita): TestResponse
    {
        return $this->actingAs($this->usuarioProfesional)->post(route('atenciones.no-show', $cita));
    }
}
