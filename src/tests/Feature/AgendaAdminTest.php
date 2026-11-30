<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class AgendaAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Cliente $cliente;

    private Profesional $profesional;

    private Servicio $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-30 10:00:00');

        $this->admin = User::factory()->create(['rol' => 'ADMIN']);

        $usuarioCliente = User::factory()->create(['rol' => 'CLIENTE', 'nombre' => 'Clienta Agenda']);
        $this->cliente = Cliente::create(['usuario_id' => $usuarioCliente->id]);

        $usuarioProfesional = User::factory()->create(['rol' => 'PROFESIONAL', 'nombre' => 'Camila Agenda']);
        $this->profesional = Profesional::create(['usuario_id' => $usuarioProfesional->id]);

        $this->servicio = Servicio::create([
            'nombre' => 'Esmaltado de prueba',
            'precio_clp' => 15000,
            'duracion_min' => 60,
            'tipo_tecnica' => 'ESMALTADO',
            'activo' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** RF-03: la administradora ve la agenda del negocio con las citas del día. */
    public function test_admin_can_see_the_business_agenda(): void
    {
        $this->crearCita(now()->copy()->setTime(12, 0), Cita::ESTADO_CONFIRMADA);

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.agenda.index'))
            ->assertOk()
            ->assertSee('Agenda del negocio')
            ->assertSee('Clienta Agenda')
            ->assertSee('Camila Agenda');
    }

    /** La agenda filtra por estado de la cita. */
    public function test_agenda_filters_by_state(): void
    {
        $servicioConfirmado = $this->crearServicio('Servicio Confirmado');
        $servicioFinalizado = $this->crearServicio('Servicio Finalizado');

        $this->crearCita(now()->copy()->setTime(12, 0), Cita::ESTADO_CONFIRMADA, $servicioConfirmado);
        $this->crearCita(now()->copy()->setTime(14, 0), Cita::ESTADO_FINALIZADA, $servicioFinalizado);

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.agenda.index', ['estado' => Cita::ESTADO_CONFIRMADA]))
            ->assertOk()
            ->assertSee('Servicio Confirmado')
            ->assertDontSee('Servicio Finalizado');
    }

    /** La agenda filtra por profesional. */
    public function test_agenda_filters_by_professional(): void
    {
        $servicioCamila = $this->crearServicio('Servicio Camila');
        $servicioDaniela = $this->crearServicio('Servicio Daniela');

        $otroUsuario = User::factory()->create(['rol' => 'PROFESIONAL', 'nombre' => 'Daniela Agenda']);
        $otroProfesional = Profesional::create(['usuario_id' => $otroUsuario->id]);

        $this->crearCita(now()->copy()->setTime(12, 0), Cita::ESTADO_CONFIRMADA, $servicioCamila, $this->profesional);
        $this->crearCita(now()->copy()->setTime(13, 0), Cita::ESTADO_CONFIRMADA, $servicioDaniela, $otroProfesional);

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.agenda.index', ['profesional_id' => $otroProfesional->id]))
            ->assertOk()
            ->assertSee('Servicio Daniela')
            ->assertDontSee('Servicio Camila');
    }

    /** RF-04: la administradora cancela una cita futura y el cupo se libera. */
    public function test_admin_can_cancel_a_future_appointment(): void
    {
        $cita = $this->crearCita(now()->copy()->setTime(12, 0), Cita::ESTADO_CONFIRMADA);

        $this->actingAs($this->admin)
            ->post(route('admin.agenda.cancelar', $cita))
            ->assertRedirect(route('admin.agenda.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_CANCELADA_A_TIEMPO,
        ]);
    }

    /** La vista muestra el botón Cancelar para una cita futura. */
    public function test_agenda_shows_cancel_action_for_a_future_appointment(): void
    {
        $cita = $this->crearCita(now()->copy()->addHour(), Cita::ESTADO_CONFIRMADA);

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.agenda.index'))
            ->assertOk()
            ->assertSee(route('admin.agenda.cancelar', $cita));
    }

    /** La administración cancela cualquier cita futura sin importar su estado (p. ej. EN_ATENCION). */
    public function test_admin_can_cancel_an_appointment_regardless_of_state(): void
    {
        $cita = $this->crearCita(now()->copy()->addHour(), Cita::ESTADO_EN_ATENCION);

        $this->actingAs($this->admin)
            ->post(route('admin.agenda.cancelar', $cita))
            ->assertRedirect(route('admin.agenda.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_CANCELACION_TARDIA,
        ]);
        $this->assertDatabaseHas('registro_incidentes', [
            'tipo' => 'CANCELACION_TARDIA',
            'entidad_ref_tipo' => 'CITA',
            'entidad_ref_id' => $cita->id,
            'usuario_id' => $this->admin->id,
        ]);
    }

    /** La administración no puede cancelar una cita cuya hora ya pasó. */
    public function test_admin_cannot_cancel_an_appointment_whose_time_passed(): void
    {
        $cita = $this->crearCita(now()->copy()->setTime(9, 30), Cita::ESTADO_CONFIRMADA);

        $this->actingAs($this->admin)
            ->from(route('admin.agenda.index'))
            ->post(route('admin.agenda.cancelar', $cita))
            ->assertSessionHasErrors('agenda');

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_CONFIRMADA,
            'cancelada_en' => null,
        ]);
    }

    /** No se puede cancelar una cita ya finalizada. */
    public function test_admin_cannot_cancel_a_non_cancellable_appointment(): void
    {
        $cita = $this->crearCita(now()->copy()->setTime(12, 0), Cita::ESTADO_FINALIZADA);

        $this->actingAs($this->admin)
            ->from(route('admin.agenda.index'))
            ->post(route('admin.agenda.cancelar', $cita))
            ->assertSessionHasErrors('agenda');

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_FINALIZADA,
        ]);
    }

    /** RF-08: la administradora registra la inasistencia y queda el incidente. */
    public function test_admin_can_register_a_no_show(): void
    {
        $cita = $this->crearCita(now()->copy()->setTime(12, 0), Cita::ESTADO_CONFIRMADA);

        $this->actingAs($this->admin)
            ->post(route('admin.agenda.no-show', $cita))
            ->assertRedirect(route('admin.agenda.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_NO_SHOW,
        ]);
        $this->assertDatabaseHas('registro_incidentes', [
            'tipo' => 'INASISTENCIA',
            'entidad_ref_tipo' => 'CITA',
            'entidad_ref_id' => $cita->id,
            'usuario_id' => $this->admin->id,
        ]);
    }

    /** Solo el rol ADMIN accede a la agenda del negocio. */
    public function test_client_role_cannot_access_the_business_agenda(): void
    {
        $usuarioCliente = User::factory()->create(['rol' => 'CLIENTE']);

        $this->actingAs($usuarioCliente)
            ->get(route('admin.agenda.index'))
            ->assertForbidden();
    }

    /** Una profesional no accede a la agenda global. */
    public function test_professional_cannot_access_the_business_agenda(): void
    {
        $usuarioProfesional = User::factory()->create(['rol' => 'PROFESIONAL']);

        $this->actingAs($usuarioProfesional)
            ->get(route('admin.agenda.index'))
            ->assertForbidden();
    }

    /** Un visitante anónimo es redirigido al inicio de sesión. */
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.agenda.index'))
            ->assertRedirect(route('login'));
    }

    private function crearServicio(string $nombre): Servicio
    {
        return Servicio::create([
            'nombre' => $nombre,
            'precio_clp' => 15000,
            'duracion_min' => 60,
            'tipo_tecnica' => 'ESMALTADO',
            'activo' => true,
        ]);
    }

    private function crearCita(
        Carbon $inicio,
        string $estado,
        ?Servicio $servicio = null,
        ?Profesional $profesional = null,
    ): Cita {
        return Cita::create([
            'uuid' => (string) Str::uuid(),
            'cliente_id' => $this->cliente->id,
            'profesional_id' => ($profesional ?? $this->profesional)->id,
            'servicio_id' => ($servicio ?? $this->servicio)->id,
            'precio_total_clp' => 15000,
            'fecha_inicio' => $inicio,
            'fecha_fin' => $inicio->copy()->addHour(),
            'estado' => $estado,
        ]);
    }
}
