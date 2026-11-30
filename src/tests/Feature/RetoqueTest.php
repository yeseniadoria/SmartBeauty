<?php

namespace Tests\Feature;

use App\Models\CicloRetoque;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\CorreoLog;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\User;
use App\Jobs\EnviarRecordatorioRetoque;
use App\Mail\RecordatorioRetoqueMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class RetoqueTest extends TestCase
{
    use RefreshDatabase;

    private User $usuarioCliente;

    private Cliente $cliente;

    private Profesional $profesional;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuarioCliente = User::factory()->create(['rol' => 'CLIENTE']);
        $this->cliente = Cliente::create(['usuario_id' => $this->usuarioCliente->id]);

        $usuarioProfesional = User::factory()->create(['rol' => 'PROFESIONAL']);
        $this->profesional = Profesional::create(['usuario_id' => $usuarioProfesional->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** UT-08: una cita de esmaltado finalizada hoy proyecta el retorno a hoy+21. */
    public function test_finalized_esmaltado_appointment_projects_return_after_21_days(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');

        $servicio = $this->crearServicio(cicloRetoqueDias: 21);
        $cita = $this->crearCita($servicio, now()->copy()->setTime(11, 0), Cita::ESTADO_FINALIZADA);

        Artisan::call('retouch:scan-daily');

        $this->assertDatabaseHas('ciclos_retoque', [
            'cita_id' => $cita->id,
            'cliente_id' => $this->cliente->id,
            'estado' => CicloRetoque::ESTADO_PENDIENTE_RECORDATORIO,
        ]);

        $ciclo = CicloRetoque::where('cita_id', $cita->id)->firstOrFail();
        $this->assertSame('2026-12-21', $ciclo->fecha_estimada->toDateString());
    }

    /** UT-09: si hay una reserva futura activa no se marca el recordatorio (RN-17). */
    public function test_does_not_mark_reminder_when_client_has_a_future_active_booking(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');
        Queue::fake();

        $servicio = $this->crearServicio(cicloRetoqueDias: 21);

        // Retorno estimado en 3 días (dentro del horizonte), sin recordatorio previo.
        $this->crearCita($servicio, now()->copy()->subDays(18)->setTime(11, 0), Cita::ESTADO_FINALIZADA);
        // Reserva futura activa del mismo servicio.
        $this->crearCita($servicio, now()->copy()->addDays(2)->setTime(11, 0), Cita::ESTADO_CONFIRMADA);

        Artisan::call('retouch:scan-daily');

        $this->assertDatabaseHas('ciclos_retoque', [
            'cliente_id' => $this->cliente->id,
            'estado' => CicloRetoque::ESTADO_PENDIENTE_RECORDATORIO,
        ]);
        $this->assertDatabaseCount('ciclos_retoque', 1);
        Queue::assertNotPushed(EnviarRecordatorioRetoque::class);
    }

    /** Dentro del horizonte se encola el correo y se marca RECORDADO tras enviarlo. */
    public function test_sends_retouch_reminder_within_horizon_without_future_booking(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');
        Queue::fake();

        $servicio = $this->crearServicio(cicloRetoqueDias: 21);
        $this->crearCita($servicio, now()->copy()->subDays(18)->setTime(11, 0), Cita::ESTADO_FINALIZADA);

        Artisan::call('retouch:scan-daily');

        $ciclo = CicloRetoque::firstOrFail();
        $correo = CorreoLog::firstOrFail();
        $this->assertSame(CicloRetoque::ESTADO_PENDIENTE_RECORDATORIO, $ciclo->estado);
        $this->assertSame('RETOQUE', $correo->tipo);
        $this->assertSame('CICLO_RETOQUE', $correo->origen_tipo);
        $this->assertSame($ciclo->id, $correo->origen_id);
        $this->assertSame('PENDIENTE', $correo->estado);
        Queue::assertPushed(EnviarRecordatorioRetoque::class, 1);

        Mail::fake();
        (new EnviarRecordatorioRetoque($correo->id, $ciclo->id))->handle();

        Mail::assertSent(RecordatorioRetoqueMail::class, fn (RecordatorioRetoqueMail $mail): bool => $mail->ciclo->id === $ciclo->id);
        $this->assertSame('ENVIADO', $correo->fresh()->estado);
        $this->assertNotNull($correo->fresh()->enviado_en);
        $ciclo->refresh();
        $this->assertSame(CicloRetoque::ESTADO_RECORDADO, $ciclo->estado);
        $this->assertSame('2026-12-03', $ciclo->fecha_estimada->toDateString());
    }

    public function test_retouch_reminder_is_not_enqueued_twice(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');
        Queue::fake();

        $servicio = $this->crearServicio(cicloRetoqueDias: 21);
        $this->crearCita($servicio, now()->copy()->subDays(18)->setTime(11, 0), Cita::ESTADO_FINALIZADA);

        Artisan::call('retouch:scan-daily');
        Artisan::call('retouch:scan-daily');

        $this->assertDatabaseCount('correo_log', 1);
        Queue::assertPushed(EnviarRecordatorioRetoque::class, 1);
    }

    /** RN-15: un servicio sin ciclo de retoque no genera proyección. */
    public function test_service_without_retouch_cycle_does_not_create_a_record(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');

        $servicio = $this->crearServicio(cicloRetoqueDias: null);
        $this->crearCita($servicio, now()->copy()->setTime(11, 0), Cita::ESTADO_FINALIZADA);

        Artisan::call('retouch:scan-daily');

        $this->assertDatabaseCount('ciclos_retoque', 0);
    }

    /** La administradora ve el listado de ciclos de retoque. */
    public function test_admin_can_see_the_retouch_listing(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');

        $servicio = $this->crearServicio(cicloRetoqueDias: 21);
        $this->crearCita($servicio, now()->copy()->subDays(18)->setTime(11, 0), Cita::ESTADO_FINALIZADA);
        Artisan::call('retouch:scan-daily');

        $admin = User::factory()->create(['rol' => 'ADMIN']);

        $this->withoutVite()
            ->actingAs($admin)
            ->get(route('admin.retoques.index'))
            ->assertOk()
            ->assertSee('Ciclos de retoque')
            ->assertSee('Esmaltado de prueba');

        $this->actingAs($admin)
            ->get(route('admin.retoques.index', ['estado' => CicloRetoque::ESTADO_RECORDADO]))
            ->assertOk();
    }

    private function crearServicio(?int $cicloRetoqueDias): Servicio
    {
        return Servicio::create([
            'nombre' => 'Esmaltado de prueba',
            'precio_clp' => 15000,
            'duracion_min' => 60,
            'tipo_tecnica' => 'ESMALTADO',
            'ciclo_retoque_dias' => $cicloRetoqueDias,
            'activo' => true,
        ]);
    }

    private function crearCita(Servicio $servicio, Carbon $fin, string $estado): Cita
    {
        return Cita::create([
            'uuid' => (string) Str::uuid(),
            'cliente_id' => $this->cliente->id,
            'profesional_id' => $this->profesional->id,
            'servicio_id' => $servicio->id,
            'precio_total_clp' => 15000,
            'fecha_inicio' => $fin->copy()->subHour(),
            'fecha_fin' => $fin,
            'estado' => $estado,
        ]);
    }
}
