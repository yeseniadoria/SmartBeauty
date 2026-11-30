<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\ListaEspera;
use App\Models\Profesional;
use App\Models\Puesto;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-30 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_sees_today_summary_and_waitlist_count(): void
    {
        $admin = User::factory()->create(['rol' => 'ADMIN', 'nombre' => 'Admin Panel']);
        $cliente = $this->crearCliente('Clienta Panel');
        $profesional = $this->crearProfesional('Especialista Panel');
        $servicio = $this->crearServicio();

        $this->crearCita($cliente, $profesional, $servicio, now()->copy()->addHours(2), Cita::ESTADO_PENDIENTE_CONFIRMACION);
        ListaEspera::create([
            'cliente_id' => $cliente->id,
            'servicio_id' => $servicio->id,
            'fecha_objetivo' => now()->toDateString(),
            'estado' => ListaEspera::ESTADO_EN_COLA,
            'orden' => 1,
        ]);

        $this->withoutVite()
            ->actingAs($admin)
            ->get(route('panel'))
            ->assertOk()
            ->assertSee('Hola, Admin Panel')
            ->assertSee('Citas de hoy')
            ->assertSee('Por confirmar hoy')
            ->assertSee('Lista de espera activa')
            ->assertSee('Clienta Panel')
            ->assertSee('Servicio Panel')
            ->assertDontSee('Catálogo de servicios');
    }

    public function test_professional_sees_only_her_own_appointments_today(): void
    {
        $profesional = $this->crearProfesional('Especialista Panel');
        $otraProfesional = $this->crearProfesional('Otra Especialista');
        $cliente = $this->crearCliente('Clienta Propia');
        $otraCliente = $this->crearCliente('Clienta Ajena');
        $servicio = $this->crearServicio();

        $this->crearCita($cliente, $profesional, $servicio, now()->copy()->addHour(), Cita::ESTADO_CONFIRMADA);
        $this->crearCita($otraCliente, $otraProfesional, $servicio, now()->copy()->addHours(3), Cita::ESTADO_CONFIRMADA);

        $this->withoutVite()
            ->actingAs($profesional->usuario)
            ->get(route('panel'))
            ->assertOk()
            ->assertSee('Mis citas de hoy')
            ->assertSee('Clienta Propia')
            ->assertDontSee('Clienta Ajena');
    }

    public function test_client_sees_the_next_upcoming_appointment(): void
    {
        $cliente = $this->crearCliente('Clienta Inicio');
        $profesional = $this->crearProfesional('Especialista Inicio');
        $servicio = $this->crearServicio();
        $this->crearCita(
            $cliente,
            $profesional,
            $servicio,
            now()->copy()->addDays(2),
            Cita::ESTADO_CONFIRMADA,
        );

        $this->withoutVite()
            ->actingAs($cliente->usuario)
            ->get(route('panel'))
            ->assertOk()
            ->assertSee('Tu próxima cita')
            ->assertSee('Servicio Panel')
            ->assertSee('Especialista Inicio')
            ->assertSee('Reservar otra hora');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('panel'))->assertRedirect(route('login'));
    }

    private function crearCliente(string $nombre): Cliente
    {
        return Cliente::create([
            'usuario_id' => User::factory()->create(['rol' => 'CLIENTE', 'nombre' => $nombre])->id,
        ]);
    }

    private function crearProfesional(string $nombre): Profesional
    {
        $puesto = Puesto::create([
            'codigo' => 'P-'.Str::upper(Str::random(5)),
            'nombre' => 'Puesto '.Str::upper(Str::random(4)),
            'activo' => true,
        ]);

        return Profesional::create([
            'usuario_id' => User::factory()->create(['rol' => 'PROFESIONAL', 'nombre' => $nombre])->id,
            'puesto_id' => $puesto->id,
            'activo' => true,
        ]);
    }

    private function crearServicio(): Servicio
    {
        return Servicio::create([
            'nombre' => 'Servicio Panel',
            'precio_clp' => 15000,
            'duracion_min' => 60,
            'tipo_tecnica' => 'ESMALTADO',
            'activo' => true,
        ]);
    }

    private function crearCita(
        Cliente $cliente,
        Profesional $profesional,
        Servicio $servicio,
        Carbon $inicio,
        string $estado,
    ): Cita {
        return Cita::create([
            'uuid' => (string) Str::uuid(),
            'cliente_id' => $cliente->id,
            'profesional_id' => $profesional->id,
            'servicio_id' => $servicio->id,
            'puesto_id' => $profesional->puesto_id,
            'precio_total_clp' => $servicio->precio_clp,
            'fecha_inicio' => $inicio,
            'fecha_fin' => $inicio->copy()->addHour(),
            'estado' => $estado,
        ]);
    }
}
