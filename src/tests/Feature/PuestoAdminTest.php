<?php

namespace Tests\Feature;

use App\Models\Puesto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Puestos físicos del salón — RF-02.
 */
class PuestoAdminTest extends TestCase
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
    private function puesto(array $atributos = []): Puesto
    {
        return Puesto::create(array_merge([
            'codigo' => 'P1',
            'nombre' => 'Mesa 1',
        ], $atributos));
    }

    /** RF-02: la administradora ve el listado de puestos. */
    public function test_admin_can_see_the_puestos_list(): void
    {
        $puesto = $this->puesto();

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.puestos.index'))
            ->assertOk()
            ->assertViewHas('puestos', fn ($puestos) => $puestos->contains($puesto));
    }

    /** RF-02: los puestos son de acceso exclusivo de la administradora. */
    public function test_non_admin_cannot_access_puestos(): void
    {
        $cliente = User::factory()->create(['rol' => 'CLIENTE']);

        $this->actingAs($cliente)
            ->get(route('admin.puestos.index'))
            ->assertForbidden();
    }

    /** RF-02: se registra un puesto físico. */
    public function test_admin_can_create_a_puesto(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.puestos.store'), [
                'codigo' => 'P4',
                'nombre' => 'Mesa 4',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('puestos', [
            'codigo' => 'P4',
            'nombre' => 'Mesa 4',
            'activo' => true,
        ]);
    }

    /** RF-02: el código del puesto no se puede repetir. */
    public function test_codigo_must_be_unique(): void
    {
        $this->puesto(['codigo' => 'P1']);

        $this->actingAs($this->admin)
            ->from(route('admin.puestos.index'))
            ->post(route('admin.puestos.store'), [
                'codigo' => 'P1',
                'nombre' => 'Mesa duplicada',
            ])
            ->assertSessionHasErrors('codigo');

        $this->assertDatabaseCount('puestos', 1);
    }

    /** RF-02: se puede editar un puesto conservando su propio código. */
    public function test_admin_can_update_a_puesto_keeping_its_own_code(): void
    {
        $puesto = $this->puesto(['codigo' => 'P1']);

        $this->actingAs($this->admin)
            ->put(route('admin.puestos.update', $puesto), [
                'codigo' => 'P1',
                'nombre' => 'Mesa principal',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('Mesa principal', $puesto->refresh()->nombre);
    }

    /** RF-02: se deshabilita y se vuelve a habilitar un puesto. */
    public function test_admin_can_disable_and_enable_a_puesto(): void
    {
        $puesto = $this->puesto();

        $this->actingAs($this->admin)
            ->patch(route('admin.puestos.deshabilitar', $puesto))
            ->assertRedirect();

        $this->assertFalse($puesto->refresh()->activo);

        $this->actingAs($this->admin)
            ->patch(route('admin.puestos.habilitar', $puesto))
            ->assertRedirect();

        $this->assertTrue($puesto->refresh()->activo);
    }
}
