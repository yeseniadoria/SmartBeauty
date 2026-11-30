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
use Tests\TestCase;

class ClienteAdminTest extends TestCase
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

        $this->cliente = Cliente::create([
            'usuario_id' => User::factory()->create(['rol' => 'CLIENTE', 'nombre' => 'Camila Ficha'])->id,
        ]);
        User::factory()->create(['rol' => 'CLIENTE', 'nombre' => 'Daniela Ficha']);

        $usuarioProfesional = User::factory()->create(['rol' => 'PROFESIONAL', 'nombre' => 'Profesional Ficha']);
        $this->profesional = Profesional::create(['usuario_id' => $usuarioProfesional->id]);

        $this->servicio = Servicio::create([
            'nombre' => 'Esmaltado ficha',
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

    /** RF-01: la administradora ve el listado de clientas. */
    public function test_admin_can_see_the_client_list(): void
    {
        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.clientes.index'))
            ->assertOk()
            ->assertSee('Clientas')
            ->assertSee('Camila Ficha');
    }

    /** El listado filtra por nombre de la clienta. */
    public function test_client_list_filters_by_name(): void
    {
        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.clientes.index', ['buscar' => 'Camila Ficha']))
            ->assertOk()
            ->assertSee('Camila Ficha')
            ->assertDontSee('Daniela Ficha');
    }

    /** RF-06: la ficha muestra el historial de citas y los ciclos de retoque. */
    public function test_admin_can_see_the_client_history(): void
    {
        $inicio = now()->copy()->setTime(12, 0);
        $cita = Cita::create([
            'uuid' => (string) Str::uuid(),
            'cliente_id' => $this->cliente->id,
            'profesional_id' => $this->profesional->id,
            'servicio_id' => $this->servicio->id,
            'precio_total_clp' => 15000,
            'fecha_inicio' => $inicio,
            'fecha_fin' => $inicio->copy()->addHour(),
            'estado' => Cita::ESTADO_FINALIZADA,
        ]);

        CicloRetoque::create([
            'cliente_id' => $this->cliente->id,
            'cita_id' => $cita->id,
            'servicio_id' => $this->servicio->id,
            'fecha_estimada' => now()->copy()->addDays(21)->toDateString(),
            'estado' => CicloRetoque::ESTADO_PENDIENTE_RECORDATORIO,
        ]);

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.clientes.show', $this->cliente))
            ->assertOk()
            ->assertSee('Camila Ficha')
            ->assertSee('Esmaltado ficha')
            ->assertSee('Historial de citas')
            ->assertSee('Ciclos de retoque');
    }

    /** Solo el rol ADMIN accede a las fichas de clientas. */
    public function test_client_role_cannot_access_client_records(): void
    {
        $usuarioCliente = User::factory()->create(['rol' => 'CLIENTE']);

        $this->actingAs($usuarioCliente)
            ->get(route('admin.clientes.index'))
            ->assertForbidden();
    }

    /** Una profesional no accede a las fichas de clientas. */
    public function test_professional_cannot_access_client_records(): void
    {
        $usuarioProfesional = User::factory()->create(['rol' => 'PROFESIONAL']);

        $this->actingAs($usuarioProfesional)
            ->get(route('admin.clientes.index'))
            ->assertForbidden();
    }

    /** Un visitante anónimo es redirigido al inicio de sesión. */
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.clientes.index'))
            ->assertRedirect(route('login'));
    }
}
