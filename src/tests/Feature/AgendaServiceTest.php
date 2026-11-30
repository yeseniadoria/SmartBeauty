<?php

namespace Tests\Feature;

use App\Models\Adicional;
use App\Models\AdicionalServicio;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\ExcepcionCalendario;
use App\Models\HorarioLaboral;
use App\Models\Profesional;
use App\Models\Puesto;
use App\Models\Servicio;
use App\Models\User;
use App\Services\AgendaService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Motor de disponibilidad — RF-03 (RN-06 capacidad, RN-07 solape,
 * RN-09 granularidad, RN-22 excepciones, RN-24 cotización).
 */
class AgendaServiceTest extends TestCase
{
    use RefreshDatabase;

    private Servicio $servicio;

    private Cliente $cliente;

    protected function setUp(): void
    {
        parent::setUp();

        // 2026-11-16 es lunes (dayOfWeekIso = 1).
        Carbon::setTestNow('2026-11-16 08:00:00');

        $usuarioCliente = User::factory()->create(['rol' => 'CLIENTE']);
        $this->cliente = Cliente::create(['usuario_id' => $usuarioCliente->id]);

        $this->servicio = Servicio::create([
            'nombre' => 'Esmaltado de prueba',
            'precio_clp' => 10000,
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

    /** RN-09: la granularidad por defecto es de 15 minutos. */
    public function test_granularidad_uses_default_when_not_configured(): void
    {
        $this->assertSame(15, $this->agenda()->granularidad());
    }

    /** RN-09: la granularidad se toma de la configuración del sistema. */
    public function test_granularidad_reads_value_from_configuration(): void
    {
        Configuracion::create(['clave' => 'SLOT_GRANULARITY_MIN', 'valor' => '30']);

        $this->assertSame(30, $this->agenda()->granularidad());
    }

    /** RN-09: la granularidad nunca baja del piso de 5 minutos. */
    public function test_granularidad_never_goes_below_five_minutes(): void
    {
        Configuracion::create(['clave' => 'SLOT_GRANULARITY_MIN', 'valor' => '1']);

        $this->assertSame(5, $this->agenda()->granularidad());
    }

    /** RN-06: la capacidad efectiva cuenta solo profesionales activos con puesto asignado. */
    public function test_capacidad_efectiva_counts_only_active_profesionales_with_puesto(): void
    {
        $this->crearProfesional('Ana');
        $this->crearProfesional('Bea');
        $this->crearProfesional('Inactiva', activo: false);

        // Profesional sin puesto fijo no contribuye a la capacidad.
        $usuarioSinPuesto = User::factory()->create(['rol' => 'PROFESIONAL']);
        Profesional::create(['usuario_id' => $usuarioSinPuesto->id, 'activo' => true]);

        $this->assertSame(2, $this->agenda()->capacidadEfectiva());
    }

    /** RN-24: cotizar un servicio sin adicionales devuelve sus valores base. */
    public function test_cotizar_returns_service_values_without_adicionales(): void
    {
        $cotizacion = $this->agenda()->cotizar($this->servicio->id);

        $this->assertSame(60, $cotizacion['duracion_min']);
        $this->assertSame(10000, $cotizacion['precio_clp']);
        $this->assertTrue($cotizacion['adicionales']->isEmpty());
        $this->assertSame($this->servicio->id, $cotizacion['servicio']->id);
    }

    /** RN-24: los adicionales activos suman duración y precio al servicio. */
    public function test_cotizar_sums_active_adicionales(): void
    {
        $adicional = $this->crearAdicional('Diseño', precio: 2000, duracion: 30);

        $cotizacion = $this->agenda()->cotizar($this->servicio->id, [$adicional->id]);

        $this->assertSame(90, $cotizacion['duracion_min']);
        $this->assertSame(12000, $cotizacion['precio_clp']);
        $this->assertCount(1, $cotizacion['adicionales']);
    }

    /** RN-24: una fila de adicional inactiva no se cotiza. */
    public function test_cotizar_ignores_adicional_with_inactive_row(): void
    {
        $adicional = $this->crearAdicional('Retiro', precio: 5000, duracion: 15, filaActiva: false);

        $cotizacion = $this->agenda()->cotizar($this->servicio->id, [$adicional->id]);

        $this->assertSame(60, $cotizacion['duracion_min']);
        $this->assertSame(10000, $cotizacion['precio_clp']);
        $this->assertTrue($cotizacion['adicionales']->isEmpty());
    }

    /** RN-24: un adicional desactivado no se cotiza aunque su fila esté activa. */
    public function test_cotizar_ignores_inactive_adicional(): void
    {
        $adicional = $this->crearAdicional('Otro', precio: 3000, duracion: 10, adicionalActivo: false);

        $cotizacion = $this->agenda()->cotizar($this->servicio->id, [$adicional->id]);

        $this->assertTrue($cotizacion['adicionales']->isEmpty());
        $this->assertSame(10000, $cotizacion['precio_clp']);
    }

    /** RN-24: un adicional ligado a otro servicio se ignora. */
    public function test_cotizar_ignores_adicional_not_linked_to_service(): void
    {
        $otroServicio = Servicio::create([
            'nombre' => 'Acrílico',
            'precio_clp' => 20000,
            'duracion_min' => 90,
            'tipo_tecnica' => 'ACRILICO',
            'activo' => true,
        ]);

        $adicional = Adicional::create(['nombre' => 'Diseño', 'tipo' => 'DISENO', 'activo' => true]);
        AdicionalServicio::create([
            'adicional_id' => $adicional->id,
            'servicio_id' => $otroServicio->id,
            'precio_clp' => 2000,
            'duracion_min' => 30,
            'activo' => true,
        ]);

        $cotizacion = $this->agenda()->cotizar($this->servicio->id, [$adicional->id]);

        $this->assertTrue($cotizacion['adicionales']->isEmpty());
        $this->assertSame(60, $cotizacion['duracion_min']);
    }

    /** RN-24: cotizar un servicio inexistente falla explícitamente. */
    public function test_cotizar_throws_for_unknown_service(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $this->agenda()->cotizar(999999);
    }

    /** RN-06: sin profesionales con puesto asignado no hay disponibilidad. */
    public function test_disponibilidad_is_empty_without_active_puestos(): void
    {
        // Profesional sin puesto fijo: no contribuye a la capacidad efectiva.
        $usuario = User::factory()->create(['rol' => 'PROFESIONAL']);
        $profesional = Profesional::create(['usuario_id' => $usuario->id, 'activo' => true]);
        $this->crearHorario($profesional, 1, '09:00:00', '11:00:00');

        $slots = $this->agenda()->disponibilidad($this->servicio->id, Carbon::parse('2026-11-16'));

        $this->assertSame([], $slots);
    }

    /** RN-22: un cierre global deja el día completo no disponible. */
    public function test_disponibilidad_is_empty_on_global_closure(): void
    {
        $this->crearPuesto('P-01');
        $profesional = $this->crearProfesional('Ana');
        $this->crearHorario($profesional, 1, '09:00:00', '11:00:00');

        ExcepcionCalendario::create([
            'tipo' => 'CIERRE',
            'fecha_desde' => '2026-11-16',
            'fecha_hasta' => '2026-11-16',
            'hora_inicio' => '10:00:00',
            'hora_fin' => '11:00:00',
            'profesional_id' => null,
            'activo' => true,
        ]);

        $slots = $this->agenda()->disponibilidad($this->servicio->id, Carbon::parse('2026-11-16'));

        $this->assertSame([], $slots);
    }

    /** RN-09: los slots respetan ventana, duración y granularidad. */
    public function test_disponibilidad_generates_slots_within_working_window(): void
    {
        $this->crearPuesto('P-01');
        $profesional = $this->crearProfesional('Ana', color: '#FF0000');
        $this->crearHorario($profesional, 1, '09:00:00', '11:00:00');

        $slots = $this->agenda()->disponibilidad($this->servicio->id, Carbon::parse('2026-11-16'));

        $this->assertCount(5, $slots);
        $this->assertSame('09:00', $slots[0]['hora']);
        $this->assertSame('10:00', $slots[4]['hora']);
        $this->assertSame($profesional->id, $slots[0]['profesional_id']);
        $this->assertSame('Ana', $slots[0]['profesional']);
        $this->assertSame('#FF0000', $slots[0]['color']);
    }

    /** RN-09: no se ofrecen slots cuyo inicio ya pasó. */
    public function test_disponibilidad_excludes_past_slots(): void
    {
        Carbon::setTestNow('2026-11-16 09:30:00');

        $this->crearPuesto('P-01');
        $profesional = $this->crearProfesional('Ana');
        $this->crearHorario($profesional, 1, '09:00:00', '11:00:00');

        $slots = $this->agenda()->disponibilidad($this->servicio->id, Carbon::parse('2026-11-16'));

        $this->assertCount(3, $slots);
        $this->assertSame('09:30', $slots[0]['hora']);
    }

    /** RN-07: la profesional no recibe slots que solapan su propia cita. */
    public function test_disponibilidad_excludes_slots_overlapping_professional_appointment(): void
    {
        $this->crearPuesto('P-01');
        $this->crearPuesto('P-02'); // capacidad 2: aísla RN-07 de RN-06

        $profesional = $this->crearProfesional('Ana');
        $this->crearHorario($profesional, 1, '09:00:00', '13:00:00');
        $this->crearCita($profesional, Carbon::parse('2026-11-16 10:00:00'), 1, Cita::ESTADO_CONFIRMADA);

        $slots = $this->agenda()->disponibilidad($this->servicio->id, Carbon::parse('2026-11-16'));
        $horas = array_column($slots, 'hora');

        $this->assertCount(6, $slots);
        $this->assertContains('09:00', $horas);
        $this->assertContains('11:00', $horas);
        $this->assertNotContains('10:00', $horas);
    }

    /** RN-06: al alcanzar la capacidad del bloque no se ofrecen más slots. */
    public function test_disponibilidad_respects_block_capacity(): void
    {
        // Capacidad = 2 profesionales con puesto fijo.
        $ana = $this->crearProfesional('Ana');
        $this->crearHorario($ana, 1, '09:00:00', '11:00:00');

        // Segunda profesional con puesto (sin horario) que ocupa el bloque 09:00.
        $bea = $this->crearProfesional('Bea');
        $this->crearCita($bea, Carbon::parse('2026-11-16 09:00:00'), 1, Cita::ESTADO_FINALIZADA);
        // Ana también ocupa el bloque 09:00 → ocupación (2) == capacidad (2).
        $this->crearCita($ana, Carbon::parse('2026-11-16 09:00:00'), 1, Cita::ESTADO_FINALIZADA);

        $slots = $this->agenda()->disponibilidad($this->servicio->id, Carbon::parse('2026-11-16'));

        $this->assertCount(1, $slots);
        $this->assertSame('10:00', $slots[0]['hora']);
    }

    /** RN-22: un cierre parcial propio recorta la ventana del profesional. */
    public function test_disponibilidad_applies_partial_closure_for_professional(): void
    {
        $this->crearPuesto('P-01');
        $profesional = $this->crearProfesional('Ana');
        $this->crearHorario($profesional, 1, '09:00:00', '13:00:00');

        ExcepcionCalendario::create([
            'tipo' => 'CIERRE',
            'fecha_desde' => '2026-11-16',
            'fecha_hasta' => '2026-11-16',
            'hora_inicio' => '10:00:00',
            'hora_fin' => '11:00:00',
            'profesional_id' => $profesional->id,
            'activo' => true,
        ]);

        $slots = $this->agenda()->disponibilidad($this->servicio->id, Carbon::parse('2026-11-16'));
        $horas = array_column($slots, 'hora');

        $this->assertCount(6, $slots);
        $this->assertContains('09:00', $horas);
        $this->assertContains('11:00', $horas);
        $this->assertNotContains('10:00', $horas);
    }

    /** RN-22: un cierre propio que cubre toda la ventana deja el día sin slots. */
    public function test_disponibilidad_is_empty_when_closure_covers_whole_window(): void
    {
        $this->crearPuesto('P-01');
        $profesional = $this->crearProfesional('Ana');
        $this->crearHorario($profesional, 1, '09:00:00', '13:00:00');

        ExcepcionCalendario::create([
            'tipo' => 'CIERRE',
            'fecha_desde' => '2026-11-16',
            'fecha_hasta' => '2026-11-16',
            'hora_inicio' => '00:00:00',
            'hora_fin' => '23:59:00',
            'profesional_id' => $profesional->id,
            'activo' => true,
        ]);

        $slots = $this->agenda()->disponibilidad($this->servicio->id, Carbon::parse('2026-11-16'));

        $this->assertSame([], $slots);
    }

    /** RN-22: una apertura extra amplía la disponibilidad fuera del horario. */
    public function test_disponibilidad_adds_extra_opening_window(): void
    {
        $this->crearPuesto('P-01');
        $profesional = $this->crearProfesional('Ana');
        $this->crearHorario($profesional, 1, '09:00:00', '11:00:00');

        ExcepcionCalendario::create([
            'tipo' => 'APERTURA_EXTRA',
            'fecha_desde' => '2026-11-16',
            'fecha_hasta' => '2026-11-16',
            'hora_inicio' => '18:00:00',
            'hora_fin' => '19:00:00',
            'profesional_id' => null,
            'activo' => true,
        ]);

        $slots = $this->agenda()->disponibilidad($this->servicio->id, Carbon::parse('2026-11-16'));
        $horas = array_column($slots, 'hora');

        $this->assertCount(6, $slots);
        $this->assertContains('18:00', $horas);
    }

    /** RN-22: un horario especial también amplía la ventana del día. */
    public function test_disponibilidad_adds_special_schedule_window(): void
    {
        $this->crearPuesto('P-01');
        $profesional = $this->crearProfesional('Ana');
        $this->crearHorario($profesional, 1, '09:00:00', '11:00:00');

        ExcepcionCalendario::create([
            'tipo' => 'HORARIO_ESPECIAL',
            'fecha_desde' => '2026-11-16',
            'fecha_hasta' => '2026-11-16',
            'hora_inicio' => '20:00:00',
            'hora_fin' => '21:00:00',
            'profesional_id' => $profesional->id,
            'activo' => true,
        ]);

        $slots = $this->agenda()->disponibilidad($this->servicio->id, Carbon::parse('2026-11-16'));
        $horas = array_column($slots, 'hora');

        $this->assertCount(6, $slots);
        $this->assertContains('20:00', $horas);
    }

    /** RN-22: una excepción de otra profesional no afecta la agenda propia. */
    public function test_disponibilidad_ignores_exception_of_another_professional(): void
    {
        $this->crearPuesto('P-01');

        $ana = $this->crearProfesional('Ana');
        $this->crearHorario($ana, 1, '09:00:00', '11:00:00');

        $bea = $this->crearProfesional('Bea');
        $this->crearHorario($bea, 1, '09:00:00', '11:00:00');

        ExcepcionCalendario::create([
            'tipo' => 'CIERRE',
            'fecha_desde' => '2026-11-16',
            'fecha_hasta' => '2026-11-16',
            'hora_inicio' => null,
            'hora_fin' => null,
            'profesional_id' => $bea->id,
            'activo' => true,
        ]);

        $slots = $this->agenda()->disponibilidad($this->servicio->id, Carbon::parse('2026-11-16'));

        $this->assertCount(5, $slots);
        $this->assertSame([$ana->id], array_values(array_unique(array_column($slots, 'profesional_id'))));
    }

    /** RN-06: los profesionales inactivos no generan disponibilidad. */
    public function test_disponibilidad_ignores_inactive_professional(): void
    {
        $this->crearPuesto('P-01');

        $ana = $this->crearProfesional('Ana');
        $this->crearHorario($ana, 1, '09:00:00', '11:00:00');

        $bea = $this->crearProfesional('Bea', activo: false);
        $this->crearHorario($bea, 1, '09:00:00', '11:00:00');

        $slots = $this->agenda()->disponibilidad($this->servicio->id, Carbon::parse('2026-11-16'));

        $this->assertCount(5, $slots);
        $this->assertSame([$ana->id], array_values(array_unique(array_column($slots, 'profesional_id'))));
    }

    /** RN-09: sin horario para el día consultado no hay disponibilidad. */
    public function test_disponibilidad_is_empty_when_professional_has_no_schedule_for_the_day(): void
    {
        $this->crearPuesto('P-01');
        $profesional = $this->crearProfesional('Ana');
        $this->crearHorario($profesional, 2, '09:00:00', '11:00:00'); // martes

        $slots = $this->agenda()->disponibilidad($this->servicio->id, Carbon::parse('2026-11-16'));

        $this->assertSame([], $slots);
    }

    /** RN-24: la duración del adicional extiende el bloque y reduce los slots. */
    public function test_disponibilidad_extended_duration_reduces_slots(): void
    {
        $this->crearPuesto('P-01');
        $profesional = $this->crearProfesional('Ana');
        $this->crearHorario($profesional, 1, '09:00:00', '11:00:00');

        $adicional = $this->crearAdicional('Diseño', precio: 2000, duracion: 30);

        $slots = $this->agenda()->disponibilidad($this->servicio->id, Carbon::parse('2026-11-16'), [$adicional->id]);

        $this->assertCount(3, $slots);
        $this->assertSame('09:00', $slots[0]['hora']);
        $this->assertSame('09:30', $slots[2]['hora']);
    }

    private function agenda(): AgendaService
    {
        return app(AgendaService::class);
    }

    private function crearPuesto(string $codigo): Puesto
    {
        return Puesto::create([
            'codigo' => $codigo,
            'nombre' => 'Puesto '.$codigo,
            'activo' => true,
        ]);
    }

    private function crearProfesional(string $nombre, bool $activo = true, ?string $color = null): Profesional
    {
        $usuario = User::factory()->create(['nombre' => $nombre, 'rol' => 'PROFESIONAL']);

        // Cada profesional tiene un puesto fijo asignado (modelo de estación propia).
        $puesto = Puesto::create([
            'codigo' => 'P-'.Str::upper(Str::random(4)),
            'nombre' => 'Puesto '.$nombre,
            'activo' => true,
        ]);

        return Profesional::create([
            'usuario_id' => $usuario->id,
            'puesto_id' => $puesto->id,
            'color_agenda' => $color,
            'activo' => $activo,
        ]);
    }

    private function crearHorario(Profesional $profesional, int $diaSemana, string $inicio, string $fin): void
    {
        HorarioLaboral::create([
            'profesional_id' => $profesional->id,
            'dia_semana' => $diaSemana,
            'hora_inicio' => $inicio,
            'hora_fin' => $fin,
            'activo' => true,
        ]);
    }

    private function crearCita(Profesional $profesional, Carbon $inicio, int $horas, string $estado): Cita
    {
        return Cita::create([
            'uuid' => (string) Str::uuid(),
            'cliente_id' => $this->cliente->id,
            'profesional_id' => $profesional->id,
            'servicio_id' => $this->servicio->id,
            'precio_total_clp' => 10000,
            'fecha_inicio' => $inicio,
            'fecha_fin' => $inicio->copy()->addHours($horas),
            'estado' => $estado,
        ]);
    }

    private function crearAdicional(
        string $nombre,
        int $precio,
        int $duracion,
        bool $filaActiva = true,
        bool $adicionalActivo = true,
    ): Adicional {
        $adicional = Adicional::create([
            'nombre' => $nombre,
            'tipo' => 'DISENO',
            'activo' => $adicionalActivo,
        ]);

        AdicionalServicio::create([
            'adicional_id' => $adicional->id,
            'servicio_id' => $this->servicio->id,
            'precio_clp' => $precio,
            'duracion_min' => $duracion,
            'activo' => $filaActiva,
        ]);

        return $adicional;
    }
}
