<?php

namespace Tests\Feature;

use App\Jobs\EnviarConfirmacionCita;
use App\Mail\ConfirmacionCitaMail;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\CorreoLog;
use App\Models\Profesional;
use App\Models\Puesto;
use App\Models\RegistroIncidente;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class ConfirmacionCitaTest extends TestCase
{
    use RefreshDatabase;

    private User $clienteUsuario;

    private Cliente $cliente;

    private Profesional $profesional;

    private Servicio $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-30 10:00:00');

        $this->clienteUsuario = User::factory()->create([
            'rol' => 'CLIENTE',
            'email' => 'cliente@example.test',
            'nombre' => 'Clienta de prueba',
        ]);
        $this->cliente = Cliente::create(['usuario_id' => $this->clienteUsuario->id]);

        $usuarioProfesional = User::factory()->create([
            'rol' => 'PROFESIONAL',
            'nombre' => 'Profesional de prueba',
        ]);
        $puesto = Puesto::create(['codigo' => 'P-01', 'nombre' => 'Puesto de prueba', 'activo' => true]);
        $this->profesional = Profesional::create([
            'usuario_id' => $usuarioProfesional->id,
            'puesto_id' => $puesto->id,
        ]);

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

    public function test_confirmation_email_is_queued_and_logged(): void
    {
        Queue::fake();
        $cita = $this->crearCita();

        $programado = app(\App\Services\ProgramarConfirmacionCitaService::class)
            ->programar($cita);

        $this->assertTrue($programado);
        $this->assertDatabaseHas('correo_log', [
            'uuid_firma' => $cita->uuid,
            'tipo' => 'CONFIRMACION',
            'destinatario' => $this->clienteUsuario->email,
            'origen_tipo' => 'CITA',
            'origen_id' => $cita->id,
            'estado' => 'PENDIENTE',
        ]);

        Queue::assertPushed(EnviarConfirmacionCita::class, fn (EnviarConfirmacionCita $job) => $job->citaId === $cita->id);
    }

    public function test_new_reservation_queues_its_confirmation_email(): void
    {
        Queue::fake();

        $inicio = now()->addDay()->setTime(10, 0);

        $this->actingAs($this->clienteUsuario)
            ->post(route('reservar.store'), [
                'servicio_id' => $this->servicio->id,
                'profesional_id' => $this->profesional->id,
                'inicio' => $inicio->format('Y-m-d H:i:s'),
                'adicionales' => [],
            ])
            ->assertRedirect(route('mis-citas.index'));

        $cita = Cita::firstOrFail();
        $this->assertDatabaseHas('correo_log', [
            'uuid_firma' => $cita->uuid,
            'estado' => 'PENDIENTE',
        ]);
        Queue::assertPushed(EnviarConfirmacionCita::class, fn (EnviarConfirmacionCita $job) => $job->citaId === $cita->id);
    }

    public function test_worker_sends_a_valid_signed_link_and_marks_email_sent(): void
    {
        Mail::fake();
        $cita = $this->crearCita();
        $correo = $this->crearCorreoLog($cita);

        (new EnviarConfirmacionCita($correo->id, $cita->id))->handle();

        Mail::assertSent(ConfirmacionCitaMail::class, function (ConfirmacionCitaMail $mail) use ($cita): bool {
            $request = Request::create($mail->urlConfirmacion);

            return $mail->cita->is($cita)
                && URL::hasValidSignature($request)
                && str_contains($mail->urlConfirmacion, route('citas.confirmar', ['uuid' => $cita->uuid], false));
        });

        $this->assertDatabaseHas('correo_log', [
            'id' => $correo->id,
            'estado' => 'ENVIADO',
            'intentos' => 1,
            'enviado_en' => '2026-11-30 10:00:00',
        ]);
    }

    public function test_valid_signed_link_confirms_a_future_pending_appointment(): void
    {
        $cita = $this->crearCita();
        $url = $this->enlaceFirmado($cita);

        $this->get($url)
            ->assertOk()
            ->assertSee('Reserva confirmada');

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_CONFIRMADA,
        ]);
    }

    public function test_unsigned_link_cannot_confirm_an_appointment(): void
    {
        $cita = $this->crearCita();

        $this->get(route('citas.confirmar', ['uuid' => $cita->uuid]))
            ->assertForbidden();

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_PENDIENTE_CONFIRMACION,
        ]);
    }

    public function test_expired_confirmation_link_is_rejected(): void
    {
        $cita = $this->crearCita();
        $url = URL::temporarySignedRoute(
            'citas.confirmar',
            now()->subMinute(),
            ['uuid' => $cita->uuid],
        );

        $this->get($url)->assertForbidden();
        $this->assertSame(Cita::ESTADO_PENDIENTE_CONFIRMACION, $cita->fresh()->estado);
    }

    public function test_reopening_a_confirmation_link_is_idempotent(): void
    {
        $cita = $this->crearCita(Cita::ESTADO_CONFIRMADA);
        $url = $this->enlaceFirmado($cita);

        $this->get($url)
            ->assertOk()
            ->assertSee('Tu reserva ya estaba confirmada');

        $this->assertSame(Cita::ESTADO_CONFIRMADA, $cita->fresh()->estado);
    }

    public function test_cancelled_appointment_cannot_be_confirmed(): void
    {
        $cita = $this->crearCita(Cita::ESTADO_CANCELADA_A_TIEMPO);
        $url = $this->enlaceFirmado($cita);

        $this->get($url)
            ->assertOk()
            ->assertSee('No se pudo confirmar la reserva');

        $this->assertSame(Cita::ESTADO_CANCELADA_A_TIEMPO, $cita->fresh()->estado);
    }

    public function test_final_mail_failure_is_logged_as_an_incident(): void
    {
        $cita = $this->crearCita();
        $correo = $this->crearCorreoLog($cita);

        (new EnviarConfirmacionCita($correo->id, $cita->id))
            ->failed(new RuntimeException('SMTP no disponible'));

        $this->assertDatabaseHas('correo_log', [
            'id' => $correo->id,
            'estado' => 'FALLIDO',
            'error_msg' => 'SMTP no disponible',
        ]);
        $this->assertDatabaseHas('registro_incidentes', [
            'tipo' => 'FALLA_CORREO',
            'entidad_ref_tipo' => 'CITA',
            'entidad_ref_id' => $cita->id,
        ]);
    }

    public function test_client_can_resend_confirmation_for_an_existing_pending_appointment(): void
    {
        Queue::fake();
        $cita = $this->crearCita();

        $this->actingAs($this->clienteUsuario)
            ->post(route('citas.confirmacion.reenviar', $cita->uuid))
            ->assertRedirect(route('mis-citas.index'))
            ->assertSessionHas('status', 'Solicitamos el reenvío del correo de confirmación. Revisa tu bandeja de entrada.');

        $this->assertDatabaseHas('correo_log', [
            'uuid_firma' => $cita->uuid,
            'estado' => 'PENDIENTE',
        ]);
        Queue::assertPushed(EnviarConfirmacionCita::class, fn (EnviarConfirmacionCita $job) => $job->citaId === $cita->id);
    }

    public function test_client_cannot_resend_confirmation_for_another_clients_appointment(): void
    {
        Queue::fake();
        $cita = $this->crearCita();
        $otroUsuario = User::factory()->create(['rol' => 'CLIENTE']);
        Cliente::create(['usuario_id' => $otroUsuario->id]);

        $this->actingAs($otroUsuario)
            ->post(route('citas.confirmacion.reenviar', $cita->uuid))
            ->assertNotFound();

        $this->assertDatabaseCount('correo_log', 0);
        Queue::assertNothingPushed();
    }

    public function test_confirmation_email_is_not_queued_for_cancelled_appointments(): void
    {
        Queue::fake();
        $cita = $this->crearCita(Cita::ESTADO_CANCELADA_A_TIEMPO);

        $programado = app(\App\Services\ProgramarConfirmacionCitaService::class)
            ->programar($cita);

        $this->assertFalse($programado);
        $this->assertDatabaseCount('correo_log', 0);
        Queue::assertNothingPushed();
    }

    public function test_pending_future_appointment_shows_resend_action(): void
    {
        $cita = $this->crearCita();

        $this->withoutVite()
            ->actingAs($this->clienteUsuario)
            ->get(route('mis-citas.index'))
            ->assertOk()
            ->assertSee('Reenviar correo de confirmación')
            ->assertSee(route('citas.confirmacion.reenviar', $cita->uuid));
    }

    private function crearCita(string $estado = Cita::ESTADO_PENDIENTE_CONFIRMACION): Cita
    {
        return Cita::create([
            'uuid' => (string) Str::uuid(),
            'cliente_id' => $this->cliente->id,
            'profesional_id' => $this->profesional->id,
            'servicio_id' => $this->servicio->id,
            'precio_total_clp' => 15000,
            'fecha_inicio' => now()->addDay(),
            'fecha_fin' => now()->addDay()->addHour(),
            'estado' => $estado,
        ]);
    }

    private function crearCorreoLog(Cita $cita): CorreoLog
    {
        return CorreoLog::create([
            'uuid_firma' => $cita->uuid,
            'tipo' => 'CONFIRMACION',
            'destinatario' => $this->clienteUsuario->email,
            'origen_tipo' => 'CITA',
            'origen_id' => $cita->id,
            'estado' => 'PENDIENTE',
        ]);
    }

    private function enlaceFirmado(Cita $cita): string
    {
        return URL::temporarySignedRoute(
            'citas.confirmar',
            now()->addHour(),
            ['uuid' => $cita->uuid],
        );
    }
}
