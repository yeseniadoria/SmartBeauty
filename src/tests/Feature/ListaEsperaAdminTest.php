<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\ListaEspera;
use App\Models\OfertaEspera;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class ListaEsperaAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Cliente $clienteA;

    private Cliente $clienteB;

    private Servicio $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-30 10:00:00');

        $this->admin = User::factory()->create(['rol' => 'ADMIN']);

        $this->clienteA = Cliente::create([
            'usuario_id' => User::factory()->create(['rol' => 'CLIENTE', 'nombre' => 'Clienta En Cola'])->id,
        ]);
        $this->clienteB = Cliente::create([
            'usuario_id' => User::factory()->create(['rol' => 'CLIENTE', 'nombre' => 'Clienta Confirmada'])->id,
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

    /** RF-05: la administradora ve la cola de espera global. */
    public function test_admin_can_see_the_global_waitlist(): void
    {
        $this->crearInscripcion($this->clienteA, ListaEspera::ESTADO_EN_COLA, 1);

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.lista-espera.index'))
            ->assertOk()
            ->assertSee('Lista de espera')
            ->assertSee('Clienta En Cola');
    }

    /** La vista filtra la cola por estado. */
    public function test_waitlist_filters_by_state(): void
    {
        $this->crearInscripcion($this->clienteA, ListaEspera::ESTADO_EN_COLA, 1);
        $this->crearInscripcion($this->clienteB, ListaEspera::ESTADO_CONFIRMADO, 2);

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.lista-espera.index', ['estado' => ListaEspera::ESTADO_CONFIRMADO]))
            ->assertOk()
            ->assertSee('Clienta Confirmada')
            ->assertDontSee('Clienta En Cola');
    }

    /** La vista muestra las ofertas de cupo emitidas. */
    public function test_admin_can_see_the_slot_offers(): void
    {
        $lista = $this->crearInscripcion($this->clienteA, ListaEspera::ESTADO_OFERTADO, 1);

        $oferta = new OfertaEspera([
            'lista_espera_id' => $lista->id,
            'uuid_firma' => (string) Str::uuid(),
            'precio_ofertado_clp' => 12000,
            'estado' => OfertaEspera::ESTADO_ENVIADA,
            'expira_en' => now()->copy()->addMinutes(15),
        ]);
        $oferta->created_at = now();
        $oferta->save();

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.lista-espera.index'))
            ->assertOk()
            ->assertSee('Ofertas de cupo')
            ->assertSee('$12.000');
    }

    /** Solo el rol ADMIN accede a la lista de espera global. */
    public function test_client_role_cannot_access_the_global_waitlist(): void
    {
        $usuarioCliente = User::factory()->create(['rol' => 'CLIENTE']);

        $this->actingAs($usuarioCliente)
            ->get(route('admin.lista-espera.index'))
            ->assertForbidden();
    }

    /** Una profesional no accede a la lista de espera global. */
    public function test_professional_cannot_access_the_global_waitlist(): void
    {
        $usuarioProfesional = User::factory()->create(['rol' => 'PROFESIONAL']);

        $this->actingAs($usuarioProfesional)
            ->get(route('admin.lista-espera.index'))
            ->assertForbidden();
    }

    /** Un visitante anónimo es redirigido al inicio de sesión. */
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.lista-espera.index'))
            ->assertRedirect(route('login'));
    }

    private function crearInscripcion(Cliente $cliente, string $estado, int $orden): ListaEspera
    {
        return ListaEspera::create([
            'cliente_id' => $cliente->id,
            'servicio_id' => $this->servicio->id,
            'fecha_objetivo' => now()->copy()->addDay()->toDateString(),
            'estado' => $estado,
            'orden' => $orden,
        ]);
    }
}
