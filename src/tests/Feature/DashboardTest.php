<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\HorarioLaboral;
use App\Models\ListaEspera;
use App\Models\OfertaEspera;
use App\Models\Profesional;
use App\Models\Puesto;
use App\Models\Servicio;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Cliente $cliente;

    private Profesional $profesional;

    private Servicio $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-15 10:00:00');

        $this->admin = User::factory()->create(['rol' => 'ADMIN']);

        $usuarioCliente = User::factory()->create(['rol' => 'CLIENTE']);
        $this->cliente = Cliente::create(['usuario_id' => $usuarioCliente->id]);

        $usuarioProfesional = User::factory()->create(['rol' => 'PROFESIONAL']);
        $puesto = Puesto::create(['codigo' => 'P-01', 'nombre' => 'Puesto 1', 'activo' => true]);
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

    /** RF-09: la administradora accede al tablero con el rango por defecto (mes actual). */
    public function test_admin_can_see_the_dashboard(): void
    {
        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.dashboard.index'))
            ->assertOk()
            ->assertSee('Rendimiento y ocupación')
            ->assertSee('01/11/2026')
            ->assertSee('30/11/2026');
    }

    /** RF-09: solo el rol ADMIN accede al tablero. */
    public function test_client_cannot_access_the_dashboard(): void
    {
        $this->actingAs($this->cliente->usuario)
            ->get(route('admin.dashboard.index'))
            ->assertForbidden();
    }

    /** RF-09: un visitante anónimo es redirigido al inicio de sesión. */
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.dashboard.index'))
            ->assertRedirect(route('login'));
    }

    /** RF-09: la ocupación efectiva se calcula sobre horas agendadas y capacidad. */
    public function test_occupancy_rate_is_computed_from_booked_hours_and_capacity(): void
    {
        // Segundo profesional con puesto fijo para que la capacidad sea 2.
        $usuarioProf2 = User::factory()->create(['rol' => 'PROFESIONAL']);
        $puesto2 = Puesto::create(['codigo' => 'P-02', 'nombre' => 'Puesto 2', 'activo' => true]);
        Profesional::create([
            'usuario_id' => $usuarioProf2->id,
            'puesto_id' => $puesto2->id,
            'activo' => true,
        ]);

        $this->crearHorarioSemanal('09:00:00', '20:00:00');

        // Ocupa puesto: 2 h el día del rango.
        $this->crearCita(Carbon::parse('2026-11-15 09:00:00'), 2, Cita::ESTADO_FINALIZADA);
        // Libera puesto: no debe sumar a las horas agendadas.
        $this->crearCita(Carbon::parse('2026-11-15 12:00:00'), 2, Cita::ESTADO_CANCELADA_A_TIEMPO);

        $metricas = app(DashboardService::class)
            ->metricas(Carbon::parse('2026-11-15'), Carbon::parse('2026-11-15'));

        $this->assertSame(2, $metricas['puestos_activos']);
        $this->assertSame(11.0, $metricas['horas_disponibles']);
        $this->assertSame(2.0, $metricas['horas_agendadas']);
        $this->assertSame(22.0, $metricas['capacidad_horas']);
        $this->assertEqualsWithDelta(9.09, $metricas['ocupacion_efectiva'], 0.001);
    }

    /** RF-09: la tasa de inasistencia es citas NO_SHOW / citas totales. */
    public function test_no_show_rate_is_no_show_over_total_appointments(): void
    {
        $this->crearCita(Carbon::parse('2026-11-15 09:00:00'), 1, Cita::ESTADO_NO_SHOW);
        $this->crearCita(Carbon::parse('2026-11-15 11:00:00'), 1, Cita::ESTADO_FINALIZADA);
        $this->crearCita(Carbon::parse('2026-11-15 13:00:00'), 1, Cita::ESTADO_CONFIRMADA);
        $this->crearCita(Carbon::parse('2026-11-15 15:00:00'), 1, Cita::ESTADO_CANCELADA_A_TIEMPO);

        $metricas = app(DashboardService::class)
            ->metricas(Carbon::parse('2026-11-15'), Carbon::parse('2026-11-15'));

        $this->assertSame(4, $metricas['citas_totales']);
        $this->assertSame(1, $metricas['citas_no_show']);
        $this->assertEqualsWithDelta(25.0, $metricas['no_show_rate'], 0.001);
    }

    /** RF-09: los ingresos recuperados suman solo las ofertas aceptadas del rango. */
    public function test_recovered_income_sums_only_accepted_offers_in_range(): void
    {
        $lista = ListaEspera::create([
            'cliente_id' => $this->cliente->id,
            'servicio_id' => $this->servicio->id,
            'fecha_objetivo' => '2026-11-15',
            'estado' => ListaEspera::ESTADO_CONFIRMADO,
            'orden' => 1,
        ]);

        $this->crearOferta($lista, 15000, OfertaEspera::ESTADO_ACEPTADA, Carbon::parse('2026-11-15 12:00:00'));
        $this->crearOferta($lista, 20000, OfertaEspera::ESTADO_RECHAZADA, Carbon::parse('2026-11-15 12:30:00'));
        $this->crearOferta($lista, 5000, OfertaEspera::ESTADO_ACEPTADA, Carbon::parse('2026-10-01 12:00:00'));

        $metricas = app(DashboardService::class)
            ->metricas(Carbon::parse('2026-11-15'), Carbon::parse('2026-11-15'));

        $this->assertSame(15000, $metricas['ingresos_recuperados']);
    }

    /** RF-09: sin datos, las métricas no dividen por cero y quedan en cero. */
    public function test_metrics_are_zero_without_data(): void
    {
        $metricas = app(DashboardService::class)
            ->metricas(Carbon::parse('2026-11-15'), Carbon::parse('2026-11-15'));

        $this->assertSame(0.0, $metricas['ocupacion_efectiva']);
        $this->assertSame(0.0, $metricas['no_show_rate']);
        $this->assertSame(0, $metricas['ingresos_recuperados']);
    }

    private function crearPuesto(string $codigo): void
    {
        Puesto::create([
            'codigo' => $codigo,
            'nombre' => 'Puesto '.$codigo,
            'activo' => true,
        ]);
    }

    private function crearHorarioSemanal(string $inicio, string $fin): void
    {
        foreach (range(1, 7) as $dia) {
            HorarioLaboral::create([
                'profesional_id' => $this->profesional->id,
                'dia_semana' => $dia,
                'hora_inicio' => $inicio,
                'hora_fin' => $fin,
                'activo' => true,
            ]);
        }
    }

    private function crearCita(Carbon $inicio, int $horas, string $estado): Cita
    {
        return Cita::create([
            'uuid' => (string) Str::uuid(),
            'cliente_id' => $this->cliente->id,
            'profesional_id' => $this->profesional->id,
            'servicio_id' => $this->servicio->id,
            'precio_total_clp' => 15000,
            'fecha_inicio' => $inicio,
            'fecha_fin' => $inicio->copy()->addHours($horas),
            'estado' => $estado,
        ]);
    }

    private function crearOferta(ListaEspera $lista, int $precio, string $estado, Carbon $resueltaEn): OfertaEspera
    {
        return OfertaEspera::create([
            'lista_espera_id' => $lista->id,
            'cita_liberada_id' => null,
            'uuid_firma' => (string) Str::uuid(),
            'precio_ofertado_clp' => $precio,
            'estado' => $estado,
            'expira_en' => $resueltaEn->copy()->addMinutes(15),
            'resuelta_en' => $resueltaEn,
        ]);
    }
}
