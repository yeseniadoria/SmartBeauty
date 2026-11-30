<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Profesional;
use App\Models\RegistroIncidente;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CancelarCitaTest extends TestCase
{
    use RefreshDatabase;

    private User $clienteUsuario;

    private Cliente $cliente;

    private Profesional $profesional;

    private Servicio $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clienteUsuario = User::factory()->create(['rol' => 'CLIENTE']);
        $this->cliente = Cliente::create(['usuario_id' => $this->clienteUsuario->id]);

        $usuarioProfesional = User::factory()->create(['rol' => 'PROFESIONAL']);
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

    public function test_cancels_at_exactly_two_hours_as_on_time(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');
        $cita = $this->crearCita(now()->copy()->addHours(2));

        $response = $this->cancelar($cita);

        $response->assertRedirect(route('mis-citas.index'));
        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_CANCELADA_A_TIEMPO,
            'motivo_cancel' => 'Cambio de planes',
            'cancelada_en' => '2026-11-30 10:00:00',
        ]);
        $this->assertDatabaseCount('registro_incidentes', 0);
    }

    public function test_late_cancellation_creates_a_medium_incident(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');
        $cita = $this->crearCita(now()->copy()->addHours(1)->addMinutes(59));

        $response = $this->cancelar($cita);

        $response->assertRedirect(route('mis-citas.index'));
        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_CANCELACION_TARDIA,
        ]);
        $this->assertDatabaseHas('registro_incidentes', [
            'tipo' => 'CANCELACION_TARDIA',
            'severidad' => 'Media',
            'entidad_ref_tipo' => 'CITA',
            'entidad_ref_id' => $cita->id,
            'usuario_id' => $this->clienteUsuario->id,
            'created_at' => '2026-11-30 10:00:00',
        ]);
    }

    public function test_cancellation_threshold_uses_configured_hours(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');
        Configuracion::create([
            'clave' => 'CANCELLATION_LATE_THRESHOLD_HOURS',
            'valor' => '3',
        ]);
        $cita = $this->crearCita(now()->copy()->addHours(2)->addMinutes(59));

        $response = $this->cancelar($cita);

        $response->assertRedirect(route('mis-citas.index'));
        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_CANCELACION_TARDIA,
        ]);
        $this->assertDatabaseCount('registro_incidentes', 1);
    }

    public function test_client_cannot_cancel_another_clients_appointment(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');
        $cita = $this->crearCita(now()->copy()->addHours(3));
        $otroUsuario = User::factory()->create(['rol' => 'CLIENTE']);
        Cliente::create(['usuario_id' => $otroUsuario->id]);

        $this->actingAs($otroUsuario)
            ->post(route('citas.cancelar', $cita->uuid))
            ->assertNotFound();

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_PENDIENTE_CONFIRMACION,
        ]);
    }

    public function test_cannot_cancel_a_cita_in_a_non_cancelable_state(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');
        $cita = $this->crearCita(
            now()->copy()->addHours(3),
            Cita::ESTADO_EN_ATENCION,
        );

        $this->cancelar($cita)->assertSessionHasErrors('cita');

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_EN_ATENCION,
            'cancelada_en' => null,
        ]);
        $this->assertDatabaseCount('registro_incidentes', 0);
    }

    public function test_client_cannot_cancel_a_cita_whose_time_already_passed(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');
        $cita = $this->crearCita(now()->copy()->subHour());

        $this->cancelar($cita)->assertSessionHasErrors('cita');

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_PENDIENTE_CONFIRMACION,
            'cancelada_en' => null,
        ]);
        $this->assertDatabaseCount('registro_incidentes', 0);
    }

    public function test_repeated_late_cancellation_does_not_duplicate_incidents(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');
        $cita = $this->crearCita(now()->copy()->addHour());

        $this->cancelar($cita)->assertRedirect(route('mis-citas.index'));
        $this->cancelar($cita)->assertSessionHasErrors('cita');

        $this->assertDatabaseCount('registro_incidentes', 1);
    }

    public function test_non_client_role_cannot_use_the_cancellation_endpoint(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');
        $cita = $this->crearCita(now()->copy()->addHours(3));
        $usuarioProfesional = User::factory()->create(['rol' => 'PROFESIONAL']);

        $this->actingAs($usuarioProfesional)
            ->post(route('citas.cancelar', $cita->uuid))
            ->assertForbidden();
    }

    public function test_client_sees_cancel_action_for_a_future_active_appointment(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');
        $cita = $this->crearCita(now()->copy()->addHours(3));

        $this->withoutVite()
            ->actingAs($this->clienteUsuario)
            ->get(route('mis-citas.index'))
            ->assertOk()
            ->assertSee('Cancelar cita')
            ->assertSee(route('citas.cancelar', $cita->uuid));
    }

    private function crearCita(
        Carbon $inicio,
        string $estado = Cita::ESTADO_PENDIENTE_CONFIRMACION,
    ): Cita {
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

    private function cancelar(Cita $cita): TestResponse
    {
        return $this->actingAs($this->clienteUsuario)
            ->post(route('citas.cancelar', $cita->uuid), [
                'motivo' => 'Cambio de planes',
            ]);
    }
}
