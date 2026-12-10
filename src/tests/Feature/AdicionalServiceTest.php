<?php

namespace Tests\Feature;

use App\Models\Adicional;
use App\Models\AdicionalServicio;
use App\Models\Servicio;
use App\Services\AdicionalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lógica de dominio de adicionales: precios por servicio — RF-02.
 */
class AdicionalServiceTest extends TestCase
{
    use RefreshDatabase;

    private AdicionalService $service;

    private Adicional $adicional;

    private Servicio $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(AdicionalService::class);

        $this->adicional = Adicional::create([
            'nombre' => 'Diseño francés',
            'tipo' => 'DISENO',
        ]);

        $this->servicio = Servicio::create([
            'nombre' => 'Esmaltado permanente',
            'precio_clp' => 18000,
            'duracion_min' => 60,
            'tipo_tecnica' => 'ESMALTADO',
        ]);
    }

    /** RF-02: permite informar precio y duración por servicio. */
    public function test_it_stores_price_and_duration_when_both_are_informed(): void
    {
        $this->service->sincronizarPrecios($this->adicional, [
            $this->servicio->id => ['precio_clp' => 6000, 'duracion_min' => 30],
        ]);

        $this->assertDatabaseHas('adicionales_servicio', [
            'adicional_id' => $this->adicional->id,
            'servicio_id' => $this->servicio->id,
            'precio_clp' => 6000,
            'duracion_min' => 30,
        ]);
    }

    /** RF-02: al actualizar solo el precio se conserva la duración existente. */
    public function test_it_keeps_the_previous_duration_when_only_the_price_is_updated(): void
    {
        $this->service->sincronizarPrecios($this->adicional, [
            $this->servicio->id => ['precio_clp' => 6000, 'duracion_min' => 30],
        ]);

        $this->service->sincronizarPrecios($this->adicional, [
            $this->servicio->id => 9000,
        ]);

        $registro = AdicionalServicio::where('adicional_id', $this->adicional->id)->firstOrFail();

        $this->assertSame(9000, $registro->precio_clp);
        $this->assertSame(30, $registro->duracion_min);
    }

    /** RF-02: volver a sincronizar el mismo servicio no duplica el registro. */
    public function test_it_does_not_duplicate_the_price_row(): void
    {
        $this->service->sincronizarPrecios($this->adicional, [$this->servicio->id => 6000]);
        $this->service->sincronizarPrecios($this->adicional, [$this->servicio->id => 7000]);

        $this->assertDatabaseCount('adicionales_servicio', 1);
        $this->assertDatabaseHas('adicionales_servicio', ['precio_clp' => 7000]);
    }

    /** RF-02: el listado entrega los adicionales con sus precios precargados. */
    public function test_it_lists_adicionales_with_their_prices_eager_loaded(): void
    {
        $this->service->sincronizarPrecios($this->adicional, [$this->servicio->id => 4000]);

        $listado = $this->service->listarConPrecios();

        $this->assertCount(1, $listado);
        $this->assertTrue($listado->first()->relationLoaded('precios'));
        $this->assertCount(1, $listado->first()->precios);
    }

    /** RF-02: el listado se entrega ordenado alfabéticamente. */
    public function test_it_lists_adicionales_alphabetically(): void
    {
        Adicional::create(['nombre' => 'Zeta', 'tipo' => 'OTRO']);
        $primero = Adicional::create(['nombre' => 'Aplicación de brillo', 'tipo' => 'OTRO']);

        $this->assertTrue($this->service->listarConPrecios()->first()->is($primero));
    }
}
