<?php

namespace Tests\Feature;

use App\Models\Configuracion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $payload = [
            'SLOT_GRANULARITY_MIN'         => '30',
            'WAITLIST_OFFER_MINUTES'       => '20',
            'WAITLIST_MIN_LEAD_MINUTES'    => '45',
            'WAITLIST_ALLOW_REOFFER'       => 'false',
            'CANCELLATION_LATE_THRESHOLD_HOURS' => '3',
            'RETOUCH_ALERT_HORIZON_DAYS'   => '5',
            'BUSINESS_DAYS_PER_WEEK'       => '6',
        ];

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
            ->put(route('admin.configuraciones.update'), [
                'SLOT_GRANULARITY_MIN' => '3', // menor que el mínimo 5
                'WAITLIST_OFFER_MINUTES' => '15',
                'WAITLIST_MIN_LEAD_MINUTES' => '30',
                'WAITLIST_ALLOW_REOFFER' => 'true',
                'CANCELLATION_LATE_THRESHOLD_HOURS' => '2',
                'RETOUCH_ALERT_HORIZON_DAYS' => '3',
                'BUSINESS_DAYS_PER_WEEK' => '7',
            ])
            ->assertSessionHasErrors('SLOT_GRANULARITY_MIN');
    }

    public function test_invalid_boolean_value_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.configuraciones.update'), [
                'SLOT_GRANULARITY_MIN' => '15',
                'WAITLIST_OFFER_MINUTES' => '15',
                'WAITLIST_MIN_LEAD_MINUTES' => '30',
                'WAITLIST_ALLOW_REOFFER' => 'quizas', // valor inválido
                'CANCELLATION_LATE_THRESHOLD_HOURS' => '2',
                'RETOUCH_ALERT_HORIZON_DAYS' => '3',
                'BUSINESS_DAYS_PER_WEEK' => '7',
            ])
            ->assertSessionHasErrors('WAITLIST_ALLOW_REOFFER');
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
