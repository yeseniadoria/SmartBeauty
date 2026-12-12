<?php

namespace Tests\Feature;

use App\Models\Configuracion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ConfiguracionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['rol' => 'ADMIN']);
    }

    /**
     * Payload base válido para actualizar la configuración operativa,
     * incluyendo el nombre del negocio exigido por la validación.
     *
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'BUSINESS_NAME'                     => 'Lina Diosa Nails',
            'SLOT_GRANULARITY_MIN'              => '15',
            'WAITLIST_OFFER_MINUTES'            => '15',
            'WAITLIST_MIN_LEAD_MINUTES'         => '30',
            'WAITLIST_ALLOW_REOFFER'            => 'true',
            'CANCELLATION_LATE_THRESHOLD_HOURS' => '2',
            'RETOUCH_ALERT_HORIZON_DAYS'        => '3',
            'BUSINESS_DAYS_PER_WEEK'            => '7',
        ], $overrides);
    }

    public function test_admin_can_view_configuration_page(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.configuraciones.index'))
            ->assertOk()
            ->assertSee('Configuración del sistema')
            ->assertSee('Granularidad de slots');
    }

    public function test_admin_can_update_all_parameters(): void
    {
        $payload = $this->payload([
            'SLOT_GRANULARITY_MIN'              => '30',
            'WAITLIST_OFFER_MINUTES'            => '20',
            'WAITLIST_MIN_LEAD_MINUTES'         => '45',
            'WAITLIST_ALLOW_REOFFER'            => 'false',
            'CANCELLATION_LATE_THRESHOLD_HOURS' => '3',
            'RETOUCH_ALERT_HORIZON_DAYS'        => '5',
            'BUSINESS_DAYS_PER_WEEK'            => '6',
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.configuraciones.update'), $payload)
            ->assertRedirect(route('admin.configuraciones.index'))
            ->assertSessionHas('status');

        $this->assertSame('30', Configuracion::obtener('SLOT_GRANULARITY_MIN'));
        $this->assertSame('20', Configuracion::obtener('WAITLIST_OFFER_MINUTES'));
        $this->assertSame('45', Configuracion::obtener('WAITLIST_MIN_LEAD_MINUTES'));
        $this->assertSame('false', Configuracion::obtener('WAITLIST_ALLOW_REOFFER'));
        $this->assertSame('3', Configuracion::obtener('CANCELLATION_LATE_THRESHOLD_HOURS'));
        $this->assertSame('5', Configuracion::obtener('RETOUCH_ALERT_HORIZON_DAYS'));
        $this->assertSame('6', Configuracion::obtener('BUSINESS_DAYS_PER_WEEK'));
    }

    public function test_invalid_slot_granularity_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.configuraciones.update'), $this->payload([
                'SLOT_GRANULARITY_MIN' => '3', // menor que el mínimo 5
            ]))
            ->assertSessionHasErrors('SLOT_GRANULARITY_MIN');
    }

    public function test_invalid_boolean_value_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.configuraciones.update'), $this->payload([
                'WAITLIST_ALLOW_REOFFER' => 'quizas', // valor inválido
            ]))
            ->assertSessionHasErrors('WAITLIST_ALLOW_REOFFER');
    }

    public function test_business_name_is_required(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.configuraciones.update'), $this->payload([
                'BUSINESS_NAME' => '',
            ]))
            ->assertSessionHasErrors('BUSINESS_NAME');
    }

    public function test_admin_can_update_business_name(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.configuraciones.update'), $this->payload([
                'BUSINESS_NAME' => 'Belleza Aurora',
            ]))
            ->assertRedirect(route('admin.configuraciones.index'))
            ->assertSessionHas('status');

        $this->assertSame('Belleza Aurora', Configuracion::obtener('BUSINESS_NAME'));
        $this->assertSame('Belleza Aurora', Configuracion::nombreNegocio());
    }

    public function test_admin_can_upload_a_logo(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)
            ->put(route('admin.configuraciones.update'), $this->payload([
                'BUSINESS_LOGO' => UploadedFile::fake()->image('logo.png', 200, 200),
            ]))
            ->assertRedirect(route('admin.configuraciones.index'))
            ->assertSessionHas('status');

        $ruta = Configuracion::obtener('BUSINESS_LOGO_PATH');

        $this->assertNotNull($ruta);
        Storage::disk('public')->assertExists($ruta);
        $this->assertSame(Storage::disk('public')->url($ruta), Configuracion::logoUrl());
    }

    public function test_uploading_a_new_logo_replaces_the_previous_one(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)
            ->put(route('admin.configuraciones.update'), $this->payload([
                'BUSINESS_LOGO' => UploadedFile::fake()->image('primero.png'),
            ]));

        $anterior = Configuracion::obtener('BUSINESS_LOGO_PATH');

        $this->actingAs($this->admin)
            ->put(route('admin.configuraciones.update'), $this->payload([
                'BUSINESS_LOGO' => UploadedFile::fake()->image('segundo.png'),
            ]));

        $nueva = Configuracion::obtener('BUSINESS_LOGO_PATH');

        $this->assertNotSame($anterior, $nueva);
        Storage::disk('public')->assertMissing($anterior);
        Storage::disk('public')->assertExists($nueva);
    }

    public function test_invalid_logo_file_is_rejected(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)
            ->put(route('admin.configuraciones.update'), $this->payload([
                'BUSINESS_LOGO' => UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('BUSINESS_LOGO');

        $this->assertNull(Configuracion::obtener('BUSINESS_LOGO_PATH'));
    }

    public function test_logo_url_is_null_when_no_logo_is_configured(): void
    {
        $this->assertNull(Configuracion::logoUrl());
    }

    public function test_business_name_falls_back_to_default(): void
    {
        $this->assertSame('Lina Diosa Nails', Configuracion::nombreNegocio());
    }

    public function test_client_cannot_access_configuration(): void
    {
        $cliente = User::factory()->create(['rol' => 'CLIENTE']);

        $this->actingAs($cliente)
            ->get(route('admin.configuraciones.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.configuraciones.index'))
            ->assertRedirect(route('login'));
    }
}
