<?php

namespace Tests\Feature;

use App\Models\RegistroIncidente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class IncidenteTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['rol' => 'ADMIN']);

        Carbon::setTestNow('2026-11-30 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** RF-08: la administradora accede al listado de la bitácora. */
    public function test_admin_can_see_the_incident_log(): void
    {
        $this->crearIncidente([
            'tipo' => 'FALLA_CORREO',
            'severidad' => 'Media',
            'descripcion' => 'No se pudo enviar el recordatorio a la clienta.',
        ]);

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.incidentes.index'))
            ->assertOk()
            ->assertSee('Incidentes operacionales')
            ->assertSee('No se pudo enviar el recordatorio a la clienta.');
    }

    /** RF-08: solo el rol ADMIN puede consultar la bitácora. */
    public function test_client_cannot_access_the_incident_log(): void
    {
        $cliente = User::factory()->create(['rol' => 'CLIENTE']);

        $this->actingAs($cliente)
            ->get(route('admin.incidentes.index'))
            ->assertForbidden();
    }

    /** RF-08: un visitante anónimo es redirigido al inicio de sesión. */
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.incidentes.index'))
            ->assertRedirect(route('login'));
    }

    /** RF-08: el filtro por severidad discrimina las entradas. */
    public function test_filters_incidents_by_severity(): void
    {
        $this->crearIncidente([
            'tipo' => 'CANCELACION_TARDIA',
            'severidad' => 'Alta',
            'descripcion' => 'Incidente de severidad alta.',
        ]);
        $this->crearIncidente([
            'tipo' => 'OTRO',
            'severidad' => 'Baja',
            'descripcion' => 'Incidente de severidad baja.',
        ]);

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.incidentes.index', ['severidad' => 'Alta']))
            ->assertOk()
            ->assertSee('Incidente de severidad alta.')
            ->assertDontSee('Incidente de severidad baja.');
    }

    /** RF-08: el filtro por tipo discrimina las entradas. */
    public function test_filters_incidents_by_type(): void
    {
        $this->crearIncidente([
            'tipo' => 'FALLA_CORREO',
            'severidad' => 'Media',
            'descripcion' => 'Falla de correo registrada.',
        ]);
        $this->crearIncidente([
            'tipo' => 'INASISTENCIA',
            'severidad' => 'Media',
            'descripcion' => 'Inasistencia sin aviso registrada.',
        ]);

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.incidentes.index', ['tipo' => 'INASISTENCIA']))
            ->assertOk()
            ->assertSee('Inasistencia sin aviso registrada.')
            ->assertDontSee('Falla de correo registrada.');
    }

    /** RF-08: el filtro por rango de fechas discrimina las entradas. */
    public function test_filters_incidents_by_date_range(): void
    {
        $this->crearIncidente([
            'descripcion' => 'Incidente de octubre.',
            'created_at' => Carbon::parse('2026-10-15 09:00:00'),
        ]);
        $this->crearIncidente([
            'descripcion' => 'Incidente de noviembre.',
            'created_at' => Carbon::parse('2026-11-20 09:00:00'),
        ]);

        $this->withoutVite()
            ->actingAs($this->admin)
            ->get(route('admin.incidentes.index', ['desde' => '2026-11-01', 'hasta' => '2026-11-30']))
            ->assertOk()
            ->assertSee('Incidente de noviembre.')
            ->assertDontSee('Incidente de octubre.');
    }

    /** RN-21: la policy permite consultar pero prohíbe crear, editar y borrar. */
    public function test_policy_allows_viewing_but_forbids_mutation(): void
    {
        $incidente = $this->crearIncidente([]);

        $this->assertTrue(Gate::forUser($this->admin)->allows('viewAny', RegistroIncidente::class));
        $this->assertTrue(Gate::forUser($this->admin)->allows('view', $incidente));

        $this->assertFalse(Gate::forUser($this->admin)->allows('create', RegistroIncidente::class));
        $this->assertFalse(Gate::forUser($this->admin)->allows('update', $incidente));
        $this->assertFalse(Gate::forUser($this->admin)->allows('delete', $incidente));
    }

    /** RN-21: la tabla es append-only: no define la columna updated_at. */
    public function test_incident_table_is_append_only_without_updated_at(): void
    {
        $this->assertFalse(Schema::hasColumn('registro_incidentes', 'updated_at'));
        $this->assertTrue(Schema::hasColumn('registro_incidentes', 'created_at'));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function crearIncidente(array $attributes): RegistroIncidente
    {
        return RegistroIncidente::create(array_merge([
            'tipo' => 'OTRO',
            'severidad' => 'Baja',
            'descripcion' => 'Incidente de prueba.',
            'accion_contingencia' => 'Se registró y notificó a la administradora.',
            'usuario_id' => $this->admin->id,
            'created_at' => now(),
        ], $attributes));
    }
}
