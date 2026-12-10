<?php

namespace Tests\Feature;

use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Catálogo de servicios — RF-02 / RN-03.
 */
class ServicioAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['rol' => 'ADMIN']);
    }

    /**
     * @param  array<string, mixed>  $atributos
     */
    private function servicio(array $atributos = []): Servicio
    {
        return Servicio::create(array_merge([
            'nombre' => 'Esmaltado permanente',
            'precio_clp' => 18000,
            'duracion_min' => 60,
            'tipo_tecnica' => 'ESMALTADO',
        ], $atributos));
    }

    /** RF-02: la administradora accede al catálogo con sus adicionales activos. */
    public function test_admin_can_see_the_service_catalog(): void
    {
        $servicio = $this->servicio();

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.servicios.index'))
            ->assertOk()
            ->assertViewHas('servicios', fn ($servicios) => $servicios->contains($servicio))
            ->assertViewHas('adicionales');
    }

    /** RF-02: el catálogo es de acceso exclusivo de la administradora. */
    public function test_non_admin_cannot_access_the_service_catalog(): void
    {
        $cliente = User::factory()->create(['rol' => 'CLIENTE']);

        $this->actingAs($cliente)
            ->get(route('admin.servicios.index'))
            ->assertForbidden();
    }

    /** RF-02: se registra un servicio con precio, duración y ciclo de retoque. */
    public function test_admin_can_create_a_service(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.servicios.store'), [
                'nombre' => 'Kapping gel',
                'descripcion' => 'Esmaltado con refuerzo',
                'precio_clp' => 25000,
                'duracion_min' => 90,
                'tipo_tecnica' => 'ESMALTADO',
                'ciclo_retoque_dias' => 21,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('servicios', [
            'nombre' => 'Kapping gel',
            'precio_clp' => 25000,
            'duracion_min' => 90,
            'tipo_tecnica' => 'ESMALTADO',
            'ciclo_retoque_dias' => 21,
        ]);
    }

    /** RN-03: la duración debe ser múltiplo de 15 minutos. */
    public function test_duracion_must_be_a_multiple_of_fifteen_minutes(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.servicios.index'))
            ->post(route('admin.servicios.store'), [
                'nombre' => 'Servicio con duración inválida',
                'precio_clp' => 20000,
                'duracion_min' => 50,
                'tipo_tecnica' => 'OTRO',
            ])
            ->assertSessionHasErrors('duracion_min');

        $this->assertDatabaseCount('servicios', 0);
    }

    /** RF-02: la técnica debe pertenecer al conjunto declarado. */
    public function test_tipo_tecnica_must_be_a_valid_option(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.servicios.index'))
            ->post(route('admin.servicios.store'), [
                'nombre' => 'Servicio con técnica inválida',
                'precio_clp' => 20000,
                'duracion_min' => 60,
                'tipo_tecnica' => 'GELISH',
            ])
            ->assertSessionHasErrors('tipo_tecnica');
    }

    /** RF-02: se actualiza el precio y la duración de un servicio. */
    public function test_admin_can_update_a_service(): void
    {
        $servicio = $this->servicio();

        $this->actingAs($this->admin)
            ->put(route('admin.servicios.update', $servicio), [
                'nombre' => $servicio->nombre,
                'precio_clp' => 30000,
                'duracion_min' => 75,
                'tipo_tecnica' => 'ACRILICO',
            ])
            ->assertRedirect();

        $servicio->refresh();

        $this->assertSame(30000, $servicio->precio_clp);
        $this->assertSame(75, $servicio->duracion_min);
        $this->assertSame('ACRILICO', $servicio->tipo_tecnica);
    }

    /** RF-02: el servicio se deshabilita y se vuelve a habilitar sin eliminarse. */
    public function test_admin_can_disable_and_enable_a_service(): void
    {
        $servicio = $this->servicio();

        $this->actingAs($this->admin)
            ->patch(route('admin.servicios.deshabilitar', $servicio))
            ->assertRedirect();

        $this->assertFalse($servicio->refresh()->activo);

        $this->actingAs($this->admin)
            ->patch(route('admin.servicios.habilitar', $servicio))
            ->assertRedirect();

        $this->assertTrue($servicio->refresh()->activo);
    }

    /** RF-02: el catálogo se entrega ordenado alfabéticamente. */
    public function test_catalog_is_listed_alphabetically(): void
    {
        $this->servicio(['nombre' => 'Zeta nails']);
        $primero = $this->servicio(['nombre' => 'Acrílico tradicional']);

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.servicios.index'))
            ->assertViewHas('servicios', fn ($servicios) => $servicios->first()->is($primero));
    }
}
