<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\ListaEspera;
use App\Models\OfertaEspera;
use App\Models\Profesional;
use App\Models\RegistroIncidente;
use App\Models\Servicio;
use App\Models\User;
use App\Services\ListaEsperaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class ListaEsperaTest extends TestCase
{
    use RefreshDatabase;

    private User $usuarioA;

    private Cliente $clienteA;

    private User $usuarioB;

    private Cliente $clienteB;

    private User $usuarioPropietario;

    private Cliente $clientePropietario;

    private Profesional $profesional;

    private Servicio $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuarioA = User::factory()->create(['rol' => 'CLIENTE']);
        $this->clienteA = Cliente::create(['usuario_id' => $this->usuarioA->id]);

        $this->usuarioB = User::factory()->create(['rol' => 'CLIENTE']);
        $this->clienteB = Cliente::create(['usuario_id' => $this->usuarioB->id]);

        $this->usuarioPropietario = User::factory()->create(['rol' => 'CLIENTE']);
        $this->clientePropietario = Cliente::create(['usuario_id' => $this->usuarioPropietario->id]);

        $usuarioProfesional = User::factory()->create(['rol' => 'PROFESIONAL']);
        $this->profesional = Profesional::create(['usuario_id' => $usuarioProfesional->id]);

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

    /** UT-07: la oferta no confirmada en 15 min expira y pasa a la siguiente en la cola. */
    public function test_offer_expires_after_the_window_and_goes_to_the_next_client(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');

        $servicio = app(ListaEsperaService::class);
        $fecha = now()->copy()->addDay();

        $listaA = $servicio->inscribir($this->clienteA, $this->servicio->id, $fecha);
        $listaB = $servicio->inscribir($this->clienteB, $this->servicio->id, $fecha);

        $cita = $this->crearCita($fecha->copy(), Cita::ESTADO_CANCELADA_A_TIEMPO);

        $ofertaA = $servicio->ofertarCupo($cita);

        $this->assertNotNull($ofertaA);
        $this->assertSame(OfertaEspera::ESTADO_ENVIADA, $ofertaA->estado);
        $this->assertSame(ListaEspera::ESTADO_OFERTADO, $listaA->refresh()->estado);
        $this->assertSame('10:15', $ofertaA->expira_en->format('H:i'));

        // Avanzamos más allá de la ventana de 15 min y corremos el scheduler.
        Carbon::setTestNow('2026-11-30 10:16:00');
        Artisan::call('waitlist:expire-offers');

        $this->assertSame(OfertaEspera::ESTADO_EXPIRADA, $ofertaA->refresh()->estado);
        $this->assertSame(ListaEspera::ESTADO_EXPIRADO, $listaA->refresh()->estado);

        $ofertaB = OfertaEspera::where('lista_espera_id', $listaB->id)->first();
        $this->assertNotNull($ofertaB);
        $this->assertSame(OfertaEspera::ESTADO_ENVIADA, $ofertaB->estado);
        $this->assertSame(ListaEspera::ESTADO_OFERTADO, $listaB->refresh()->estado);
    }

    /** Aceptar la oferta reasigna el cupo a la clienta ofertada. */
    public function test_accepting_the_offer_reassigns_the_appointment(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');

        $servicio = app(ListaEsperaService::class);
        $servicio->inscribir($this->clienteA, $this->servicio->id, now()->copy()->addDay());

        $cita = $this->crearCita(now()->copy()->addDay(), Cita::ESTADO_CANCELADA_A_TIEMPO);
        $oferta = $servicio->ofertarCupo($cita);

        $this->actingAs($this->usuarioA)
            ->post(route('lista-espera.aceptar', $oferta->uuid_firma))
            ->assertRedirect(route('mis-citas.index'));

        $this->assertDatabaseHas('citas', [
            'id' => $cita->id,
            'cliente_id' => $this->clienteA->id,
            'estado' => Cita::ESTADO_CONFIRMADA,
        ]);
        $this->assertSame(OfertaEspera::ESTADO_ACEPTADA, $oferta->refresh()->estado);
        $this->assertDatabaseHas('lista_espera', [
            'id' => $oferta->lista_espera_id,
            'estado' => ListaEspera::ESTADO_CONFIRMADO,
        ]);
    }

    /** El enlace firmado del correo permite aceptar el cupo sin sesión. */
    public function test_signed_public_link_accepts_the_offer(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');

        $servicio = app(ListaEsperaService::class);
        $servicio->inscribir($this->clienteA, $this->servicio->id, now()->copy()->addDay());

        $cita = $this->crearCita(now()->copy()->addDay(), Cita::ESTADO_CANCELADA_A_TIEMPO);
        $oferta = $servicio->ofertarCupo($cita);

        $url = URL::temporarySignedRoute(
            'ofertas.aceptar',
            now()->copy()->addMinutes(15),
            ['uuid' => $oferta->uuid_firma],
        );

        $this->withoutVite()
            ->get($url)
            ->assertOk()
            ->assertSee('Cupo confirmado');

        $this->assertSame(OfertaEspera::ESTADO_ACEPTADA, $oferta->refresh()->estado);
    }

    /** Cancelar una cita libera el cupo hacia la lista de espera (integración con RF-04). */
    public function test_cancelling_an_appointment_offers_the_slot_to_the_waitlist(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');

        $servicio = app(ListaEsperaService::class);
        $servicio->inscribir($this->clienteA, $this->servicio->id, now()->copy()->addDay());

        $cita = $this->crearCita(now()->copy()->addDay());

        $this->actingAs($this->usuarioPropietario)
            ->post(route('citas.cancelar', $cita->uuid))
            ->assertRedirect(route('mis-citas.index'));

        $this->assertSame(
            ListaEspera::ESTADO_OFERTADO,
            ListaEspera::where('cliente_id', $this->clienteA->id)->firstOrFail()->estado,
        );
        $this->assertDatabaseHas('ofertas_espera', [
            'cita_liberada_id' => $cita->id,
            'estado' => OfertaEspera::ESTADO_ENVIADA,
        ]);
    }

    /** RN-23: un cupo con poca antelación no se oferta y queda registrado como incidente. */
    public function test_slot_below_minimum_lead_is_not_offered(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');

        $servicio = app(ListaEsperaService::class);
        $servicio->inscribir($this->clienteA, $this->servicio->id, now()->copy()->addDay());

        $cita = $this->crearCita(now()->copy()->addMinutes(20));

        $this->assertNull($servicio->ofertarCupo($cita));

        $this->assertDatabaseCount('ofertas_espera', 0);
        $this->assertDatabaseHas('registro_incidentes', [
            'tipo' => 'OFERTA_EXPIRADA',
            'entidad_ref_tipo' => 'CITA',
            'entidad_ref_id' => $cita->id,
        ]);
        $this->assertSame(
            ListaEspera::ESTADO_EN_COLA,
            ListaEspera::where('cliente_id', $this->clienteA->id)->firstOrFail()->estado,
        );
    }

    /** La inscripción crea una fila EN_COLA y solo la puede hacer una clienta. */
    public function test_client_can_join_the_waitlist(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');

        $respuesta = $this->actingAs($this->usuarioA)->post(route('lista-espera.store'), [
            'servicio_id' => $this->servicio->id,
            'fecha_objetivo' => now()->copy()->addDay()->toDateString(),
        ]);

        $respuesta->assertRedirect(route('lista-espera.index'));
        $this->assertDatabaseHas('lista_espera', [
            'cliente_id' => $this->clienteA->id,
            'servicio_id' => $this->servicio->id,
            'estado' => ListaEspera::ESTADO_EN_COLA,
        ]);

        $usuarioProfesional = User::factory()->create(['rol' => 'PROFESIONAL']);
        $this->actingAs($usuarioProfesional)
            ->post(route('lista-espera.store'), [
                'servicio_id' => $this->servicio->id,
                'fecha_objetivo' => now()->copy()->addDay()->toDateString(),
            ])
            ->assertForbidden();
    }

    private function crearCita(Carbon $inicio, string $estado = Cita::ESTADO_CONFIRMADA): Cita
    {
        return Cita::create([
            'uuid' => (string) Str::uuid(),
            'cliente_id' => $this->clientePropietario->id,
            'profesional_id' => $this->profesional->id,
            'servicio_id' => $this->servicio->id,
            'precio_total_clp' => 15000,
            'fecha_inicio' => $inicio,
            'fecha_fin' => $inicio->copy()->addHour(),
            'estado' => $estado,
        ]);
    }
}
