<?php

namespace Tests\Feature;

use App\Models\Adicional;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Adicionales y su precio por servicio — RF-02.
 */
class AdicionalAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Servicio $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['rol' => 'ADMIN']);

        $this->servicio = Servicio::create([
            'nombre' => 'Esmaltado permanente',
            'precio_clp' => 18000,
            'duracion_min' => 60,
            'tipo_tecnica' => 'ESMALTADO',
        ]);
    }

    /**
     * @param  array<string, mixed>  $atributos
     */
    private function adicional(array $atributos = []): Adicional
    {
        return Adicional::create(array_merge([
            'nombre' => 'Diseño francés',
            'tipo' => 'DISENO',
        ], $atributos));
    }

    /** RF-02: la administradora ve los adicionales y los servicios vigentes. */
    public function test_admin_can_see_the_adicionales_list(): void
    {
        $adicional = $this->adicional();

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.adicionales.index'))
            ->assertOk()
            ->assertViewHas('adicionales', fn ($adicionales) => $adicionales->contains($adicional))
            ->assertViewHas('servicios', fn ($servicios) => $servicios->contains($this->servicio));
    }

    /** RF-02: los adicionales son de acceso exclusivo de la administradora. */
    public function test_non_admin_cannot_access_adicionales(): void
    {
        $cliente = User::factory()->create(['rol' => 'CLIENTE']);

        $this->actingAs($cliente)
            ->get(route('admin.adicionales.index'))
            ->assertForbidden();
    }

    /** RF-02: se registra un adicional. */
    public function test_admin_can_create_an_adicional(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.adicionales.store'), [
                'nombre' => 'Retiro de otro manicurista',
                'tipo' => 'RETIRO',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('adicionales', [
            'nombre' => 'Retiro de otro manicurista',
            'tipo' => 'RETIRO',
        ]);
    }

    /** RF-02: el tipo de adicional debe ser válido. */
    public function test_tipo_must_be_a_valid_option(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.adicionales.index'))
            ->post(route('admin.adicionales.store'), [
                'nombre' => 'Adicional inválido',
                'tipo' => 'DECORACION',
            ])
            ->assertSessionHasErrors('tipo');
    }

    /** RF-02: se actualiza un adicional. */
    public function test_admin_can_update_an_adicional(): void
    {
        $adicional = $this->adicional();

        $this->actingAs($this->admin)
            ->put(route('admin.adicionales.update', $adicional), [
                'nombre' => 'Diseño francés premium',
                'tipo' => 'DISENO',
            ])
            ->assertRedirect();

        $this->assertSame('Diseño francés premium', $adicional->refresh()->nombre);
    }

    /** RF-02: se carga el precio del adicional para un servicio. */
    public function test_admin_can_store_the_price_of_an_adicional_per_service(): void
    {
        $adicional = $this->adicional();

        $this->actingAs($this->admin)
            ->put(route('admin.adicionales.precios', $adicional), [
                'precios' => [$this->servicio->id => 5000],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('adicionales_servicio', [
            'adicional_id' => $adicional->id,
            'servicio_id' => $this->servicio->id,
            'precio_clp' => 5000,
        ]);
    }

    /** RF-02: los precios no pueden ser negativos. */
    public function test_prices_cannot_be_negative(): void
    {
        $adicional = $this->adicional();

        $this->actingAs($this->admin)
            ->from(route('admin.adicionales.index'))
            ->put(route('admin.adicionales.precios', $adicional), [
                'precios' => [$this->servicio->id => -5000],
            ])
            ->assertSessionHasErrors('precios.'.$this->servicio->id);

        $this->assertDatabaseCount('adicionales_servicio', 0);
    }

    /** RF-02: se deshabilita y se vuelve a habilitar un adicional. */
    public function test_admin_can_disable_and_enable_an_adicional(): void
    {
        $adicional = $this->adicional();

        $this->actingAs($this->admin)
            ->patch(route('admin.adicionales.deshabilitar', $adicional))
            ->assertRedirect();

        $this->assertFalse($adicional->refresh()->activo);

        $this->actingAs($this->admin)
            ->patch(route('admin.adicionales.habilitar', $adicional))
            ->assertRedirect();

        $this->assertTrue($adicional->refresh()->activo);
    }
}
