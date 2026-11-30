<?php

namespace Tests\Feature;

use App\Jobs\EnviarRecordatorioCita;
use App\Mail\RecordatorioCitaMail;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\CorreoLog;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class RecordatorioCitaTest extends TestCase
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
            'email' => 'clienta@example.test',
            'nombre' => 'Clienta de prueba',
        ]);
        $this->cliente = Cliente::create(['usuario_id' => $this->clienteUsuario->id]);

        $usuarioProfesional = User::factory()->create(['rol' => 'PROFESIONAL', 'nombre' => 'Especialista']);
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

    /** El comando registra y despacha el recordatorio de las citas confirmadas dentro de 24 h. */
    public function test_reminder_is_queued_and_logged_within_24_hours(): void
    {
        Queue::fake();
        $cita = $this->crearCita(now()->addHours(13), Cita::ESTADO_CONFIRMADA);

        Artisan::call('citas:send-reminders');

        $this->assertDatabaseHas('correo_log', [
            'uuid_firma' => $cita->uuid,
            'tipo' => 'RECORDATORIO_24H',
            'destinatario' => $this->clienteUsuario->email,
            'origen_tipo' => 'CITA',
            'origen_id' => $cita->id,
            'estado' => 'PENDIENTE',
        ]);

        Queue::assertPushed(
            EnviarRecordatorioCita::class,
            fn (EnviarRecordatorioCita $job) => $job->citaId === $cita->id,
        );
    }

    /** Una cita fuera de la ventana de 24 h no recibe recordatorio. */
    public function test_reminder_is_not_sent_beyond_the_24_hour_window(): void
    {
        Queue::fake();
        $this->crearCita(now()->addDays(3), Cita::ESTADO_CONFIRMADA);

        Artisan::call('citas:send-reminders');

        $this->assertDatabaseCount('correo_log', 0);
        Queue::assertNothingPushed();
    }

    /** Una reserva sin confirmar no recibe recordatorio. */
    public function test_reminder_is_not_sent_for_non_confirmed_appointments(): void
    {
        Queue::fake();
        $this->crearCita(now()->addHours(13), Cita::ESTADO_PENDIENTE_CONFIRMACION);

        Artisan::call('citas:send-reminders');

        $this->assertDatabaseCount('correo_log', 0);
        Queue::assertNothingPushed();
    }

    /** El recordatorio es idempotente: correr el comando dos veces no duplica el envío. */
    public function test_reminder_is_not_sent_twice(): void
    {
        Queue::fake();
        $this->crearCita(now()->addHours(13), Cita::ESTADO_CONFIRMADA);

        Artisan::call('citas:send-reminders');
        Artisan::call('citas:send-reminders');

        $this->assertDatabaseCount('correo_log', 1);
        Queue::assertPushed(EnviarRecordatorioCita::class, 1);
    }

    /** El job arma el correo con enlaces firmados válidos para confirmar y cancelar. */
    public function test_worker_sends_a_valid_signed_link_marking_email_sent(): void
    {
        Mail::fake();
        $cita = $this->crearCita(now()->addHours(13), Cita::ESTADO_CONFIRMADA);
        $correo = $this->crearCorreoLog($cita);

        (new EnviarRecordatorioCita($correo->id, $cita->id))->handle();

        Mail::assertSent(RecordatorioCitaMail::class, function (RecordatorioCitaMail $mail) use ($cita): bool {
            $confirmar = Request::create($mail->urlConfirmacion);
            $cancelar = Request::create($mail->urlCancelacion);

            return $mail->cita->is($cita)
                && URL::hasValidSignature($confirmar)
                && URL::hasValidSignature($cancelar)
                && str_contains($mail->urlCancelacion, route('citas.cancelar.publico', ['uuid' => $cita->uuid], false));
        });

        $this->assertDatabaseHas('correo_log', [
            'id' => $correo->id,
            'estado' => 'ENVIADO',
            'intentos' => 1,
            'enviado_en' => '2026-11-30 10:00:00',
        ]);
    }

    /** El enlace firmado del correo cancela la cita y la clasifica (RF-04). */
    public function test_signed_public_link_cancels_the_appointment(): void
    {
        $cita = $this->crearCita(now()->addHours(13), Cita::ESTADO_CONFIRMADA);

        $url = URL::temporarySignedRoute(
            'citas.cancelar.publico',
            now()->addHours(13),
            ['uuid' => $cita->uuid],
        );

        $this->withoutVite()
            ->get($url)
            ->assertOk()
            ->assertSee('Reserva cancelada');

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'estado' => Cita::ESTADO_CANCELADA_A_TIEMPO,
        ]);
    }

    /** Sin firma válida el enlace de cancelación es rechazado y no altera la cita. */
    public function test_unsigned_cancel_link_is_rejected(): void
    {
        $cita = $this->crearCita(now()->addHours(13), Cita::ESTADO_CONFIRMADA);

        $this->get(route('citas.cancelar.publico', ['uuid' => $cita->uuid]))
            ->assertForbidden();

        $this->assertSame(Cita::ESTADO_CONFIRMADA, $cita->fresh()->estado);
    }

    /** El fallo definitivo del correo queda registrado como incidente (RNF-03). */
    public function test_final_reminder_failure_is_logged_as_an_incident(): void
    {
        $cita = $this->crearCita(now()->addHours(13), Cita::ESTADO_CONFIRMADA);
        $correo = $this->crearCorreoLog($cita);

        (new EnviarRecordatorioCita($correo->id, $cita->id))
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

    private function crearCita(Carbon $inicio, string $estado): Cita
    {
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

    private function crearCorreoLog(Cita $cita): CorreoLog
    {
        return CorreoLog::create([
            'uuid_firma' => $cita->uuid,
            'tipo' => 'RECORDATORIO_24H',
            'destinatario' => $this->clienteUsuario->email,
            'origen_tipo' => 'CITA',
            'origen_id' => $cita->id,
            'estado' => 'PENDIENTE',
        ]);
    }
}
