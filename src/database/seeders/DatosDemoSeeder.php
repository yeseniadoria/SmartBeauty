<?php

namespace Database\Seeders;

use App\Models\Cita;
use App\Models\CitaAdicional;
use App\Models\CicloRetoque;
use App\Models\Cliente;
use App\Models\CorreoLog;
use App\Models\ListaEspera;
use App\Models\OfertaEspera;
use App\Models\Profesional;
use App\Models\Puesto;
use App\Models\RegistroIncidente;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Datos de demostración para pruebas visuales del dashboard, agenda,
 * lista de espera, ofertas y alertas de retoque.
 *
 * Idempotente: limpia las tablas operativas antes de poblar.
 */
class DatosDemoSeeder extends Seeder
{
    public function run(): void
    {
        // Limpia tablas operativas respetando orden de dependencias
        // (compatible con MySQL y SQLite de testing).
        OfertaEspera::query()->delete();
        CicloRetoque::query()->delete();
        CitaAdicional::query()->delete();
        CorreoLog::query()->delete();
        RegistroIncidente::query()->delete();
        ListaEspera::query()->delete();
        Cita::query()->delete();

        // Clientes de demostración adicionales.
        $clientes = $this->crearClientes();

        // Servicios y profesionales disponibles.
        $servicios = Servicio::where('activo', true)->get();
        $profesionales = Profesional::where('activo', true)->get();

        // Asegura que cada profesional tenga un puesto asignado.
        $this->asignarPuestosAFaltantes($profesionales);
        $profesionales = Profesional::where('activo', true)->whereNotNull('puesto_id')->get();

        // Citas pasadas (últimos 30 días): finalizadas, no-show, canceladas.
        $this->crearCitasPasadas($clientes, $servicios, $profesionales);

        // Citas futuras (próximos 14 días): confirmadas y pendientes.
        $this->crearCitasFuturas($clientes, $servicios, $profesionales);

        // Lista de espera con ofertas (algunas aceptadas = ingresos recuperados).
        $this->crearListaEsperaYOfertas($clientes, $servicios);

        // Ciclos de retoque con alertas próximas y vencidas.
        $this->crearCiclosRetoque($clientes, $servicios, $profesionales);

        // Bitácora de correos enviados.
        $this->crearCorreoLog($clientes);

        // Incidentes operativos.
        $this->crearIncidentes();

        $this->command->info('Datos de demostración cargados.');
    }

    /**
     * Asigna el primer puesto libre a los profesionales que no tienen uno.
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, Profesional>  $profesionales
     */
    private function asignarPuestosAFaltantes($profesionales): void
    {
        $ocupados = Profesional::whereNotNull('puesto_id')->pluck('puesto_id')->all();
        $puestosLibres = Puesto::where('activo', true)
            ->whereNotIn('id', $ocupados)
            ->orderBy('id')
            ->pluck('id')
            ->all();

        foreach ($profesionales as $profesional) {
            if ($profesional->puesto_id === null && ! empty($puestosLibres)) {
                $profesional->update(['puesto_id' => array_shift($puestosLibres)]);
            }
        }
    }

    /**
     * @return array<int, Cliente>
     */
    private function crearClientes(): array
    {
        $nombres = [
            ['Sofía Ramírez', 'sofia@demo.cl'],
            ['Valentina Castillo', 'valentina@demo.cl'],
            ['Isidora Morales', 'isidora@demo.cl'],
            ['Antonia Rojas', 'antonia@demo.cl'],
            ['Josefina Herrera', 'josefina@demo.cl'],
            ['Constanza Vega', 'constanza@demo.cl'],
            ['Francisca Pardo', 'francisca@demo.cl'],
            ['Macarena Núñez', 'macarena@demo.cl'],
        ];

        $clientes = [];
        $telefonos = [
            '+56911111111', '+56922222222', '+56933333333', '+56944444444',
            '+56955555555', '+56966666666', '+56977777777', '+56988888888',
        ];

        foreach ($nombres as $i => [$nombre, $email]) {
            $usuario = User::updateOrCreate(
                ['email' => $email],
                [
                    'nombre' => $nombre,
                    'password_hash' => Hash::make('Demo1234!'),
                    'rol' => 'CLIENTE',
                    'activo' => true,
                ]
            );

            $cliente = Cliente::firstOrCreate(['usuario_id' => $usuario->id]);
            $cliente->asignarTelefonoDesdeTexto($telefonos[$i]);
            $cliente->save();
            $clientes[] = $cliente;
        }

        // Asegurarse de incluir los 2 clientes base del UsuarioSeeder.
        foreach (User::where('rol', 'CLIENTE')->get() as $usuario) {
            $cliente = Cliente::where('usuario_id', $usuario->id)->first();
            if ($cliente && ! in_array($cliente, $clientes, true)) {
                $clientes[] = $cliente;
            }
        }

        return $clientes;
    }

    /**
     * @param  array<int, Cliente>  $clientes
     * @param  \Illuminate\Database\Eloquent\Collection<int, Servicio>  $servicios
     * @param  \Illuminate\Database\Eloquent\Collection<int, Profesional>  $profesionales
     */
    private function crearCitasPasadas(
        array $clientes,
        $servicios,
        $profesionales
    ): void {
        $hoy = Carbon::today();
        $horas = ['09:00', '10:00', '11:00', '12:00', '15:00', '16:00', '17:00', '18:00'];
        $estados = [
            Cita::ESTADO_FINALIZADA, Cita::ESTADO_FINALIZADA, Cita::ESTADO_FINALIZADA,
            Cita::ESTADO_FINALIZADA, Cita::ESTADO_NO_SHOW,
            Cita::ESTADO_CANCELADA_A_TIEMPO, Cita::ESTADO_CANCELACION_TARDIA,
        ];

        // Últimos 30 días, 2-3 citas por día (distribuidas entre profesionales).
        for ($diasAtras = 30; $diasAtras >= 1; $diasAtras--) {
            $fecha = $hoy->copy()->subDays($diasAtras);

            // Genera slots únicos (profesional × hora) para el día.
            $slots = [];
            foreach ($profesionales as $profesional) {
                foreach ($horas as $hora) {
                    $slots[] = [$profesional, $hora];
                }
            }
            shuffle($slots);

            $numCitas = min(random_int(2, 3), count($slots));

            for ($i = 0; $i < $numCitas; $i++) {
                [$profesional, $hora] = array_pop($slots);
                $servicio = $servicios->random();
                $cliente = $clientes[array_rand($clientes)];
                $estado = $estados[array_rand($estados)];

                $horaInicio = $fecha->copy()->setTimeFromTimeString($hora);
                $horaFin = $horaInicio->copy()->addMinutes($servicio->duracion_min);

                $cita = Cita::create([
                    'uuid' => (string) Str::uuid(),
                    'cliente_id' => $cliente->id,
                    'profesional_id' => $profesional->id,
                    'servicio_id' => $servicio->id,
                    'puesto_id' => in_array($estado, Cita::ESTADOS_LIBERAN_PUESTO, true)
                        ? null
                        : $profesional->puesto_id,
                    'precio_total_clp' => $servicio->precio_clp,
                    'fecha_inicio' => $horaInicio,
                    'fecha_fin' => $horaFin,
                    'estado' => $estado,
                    'motivo_cancel' => str_contains($estado, 'CANCEL') ? 'Imprevisto personal' : null,
                    'cancelada_en' => str_contains($estado, 'CANCEL') ? $horaInicio->copy()->subHours(random_int(1, 12)) : null,
                ]);

                // Ciclo de retoque para servicios con ciclo definido y finalizadas.
                if ($estado === Cita::ESTADO_FINALIZADA && $servicio->ciclo_retoque_dias) {
                    CicloRetoque::create([
                        'cliente_id' => $cliente->id,
                        'cita_id' => $cita->id,
                        'servicio_id' => $servicio->id,
                        'fecha_estimada' => $fecha->copy()->addDays($servicio->ciclo_retoque_dias),
                        'estado' => CicloRetoque::ESTADO_PENDIENTE_RECORDATORIO,
                    ]);
                }
            }
        }
    }

    /**
     * @param  array<int, Cliente>  $clientes
     * @param  \Illuminate\Database\Eloquent\Collection<int, Servicio>  $servicios
     * @param  \Illuminate\Database\Eloquent\Collection<int, Profesional>  $profesionales
     */
    private function crearCitasFuturas(
        array $clientes,
        $servicios,
        $profesionales
    ): void {
        $hoy = Carbon::today();
        $horas = ['09:00', '10:00', '11:00', '12:00', '15:00', '16:00', '17:00', '18:00'];

        // Próximos 14 días, 1-2 citas por día.
        for ($diasAdelante = 1; $diasAdelante <= 14; $diasAdelante++) {
            $fecha = $hoy->copy()->addDays($diasAdelante);

            // Slots únicos (profesional × hora) para el día.
            $slots = [];
            foreach ($profesionales as $profesional) {
                foreach ($horas as $hora) {
                    $slots[] = [$profesional, $hora];
                }
            }
            shuffle($slots);

            $numCitas = min(random_int(1, 2), count($slots));

            for ($i = 0; $i < $numCitas; $i++) {
                [$profesional, $hora] = array_pop($slots);
                $servicio = $servicios->random();
                $cliente = $clientes[array_rand($clientes)];

                $horaInicio = $fecha->copy()->setTimeFromTimeString($hora);
                $horaFin = $horaInicio->copy()->addMinutes($servicio->duracion_min);

                Cita::create([
                    'uuid' => (string) Str::uuid(),
                    'cliente_id' => $cliente->id,
                    'profesional_id' => $profesional->id,
                    'servicio_id' => $servicio->id,
                    'puesto_id' => $profesional->puesto_id,
                    'precio_total_clp' => $servicio->precio_clp,
                    'fecha_inicio' => $horaInicio,
                    'fecha_fin' => $horaFin,
                    'estado' => $diasAdelante <= 3 ? Cita::ESTADO_CONFIRMADA : Cita::ESTADO_PENDIENTE_CONFIRMACION,
                ]);
            }
        }

        // Agenda "llena" hoy: 4 citas en el día de hoy (2 por profesional).
        foreach ($profesionales as $profesional) {
            for ($i = 0; $i < 2; $i++) {
                $servicio = $servicios->random();
                $cliente = $clientes[array_rand($clientes)];
                $horaBase = $i === 0 ? '10:00' : '15:00';

                Cita::create([
                    'uuid' => (string) Str::uuid(),
                    'cliente_id' => $cliente->id,
                    'profesional_id' => $profesional->id,
                    'servicio_id' => $servicio->id,
                    'puesto_id' => $profesional->puesto_id,
                    'precio_total_clp' => $servicio->precio_clp,
                    'fecha_inicio' => $hoy->copy()->setTimeFromTimeString($horaBase),
                    'fecha_fin' => $hoy->copy()->setTimeFromTimeString($horaBase)->addMinutes($servicio->duracion_min),
                    'estado' => Cita::ESTADO_CONFIRMADA,
                ]);
            }
        }
    }

    /**
     * @param  array<int, Cliente>  $clientes
     * @param  \Illuminate\Database\Eloquent\Collection<int, Servicio>  $servicios
     */
    private function crearListaEsperaYOfertas(array $clientes, $servicios): void
    {
        $hoy = Carbon::today();

        // 5 clientes en cola para fechas próximas.
        for ($i = 0; $i < 5; $i++) {
            $cliente = $clientes[array_rand($clientes)];
            $servicio = $servicios->random();
            $fechaObjetivo = $hoy->copy()->addDays(random_int(1, 7));

            $espera = ListaEspera::create([
                'cliente_id' => $cliente->id,
                'servicio_id' => $servicio->id,
                'fecha_objetivo' => $fechaObjetivo,
                'estado' => $i < 2 ? ListaEspera::ESTADO_OFERTADO : ListaEspera::ESTADO_EN_COLA,
                'orden' => $i + 1,
            ]);

            if ($i < 2) {
                // Oferta ACEPTADA para el primero (ingresos recuperados), EXPIRADA para el segundo.
                $estado = $i === 0 ? OfertaEspera::ESTADO_ACEPTADA : OfertaEspera::ESTADO_EXPIRADA;
                OfertaEspera::create([
                    'lista_espera_id' => $espera->id,
                    'cita_liberada_id' => null,
                    'uuid_firma' => (string) Str::uuid(),
                    'precio_ofertado_clp' => $servicio->precio_clp,
                    'estado' => $estado,
                    'expira_en' => $hoy->copy()->addMinutes(15),
                    'resuelta_en' => $estado === OfertaEspera::ESTADO_ACEPTADA ? $hoy : null,
                    'created_at' => $hoy,
                ]);

                $espera->estado = $estado === OfertaEspera::ESTADO_ACEPTADA
                    ? ListaEspera::ESTADO_CONFIRMADO
                    : ListaEspera::ESTADO_EXPIRADO;
                $espera->save();
            }
        }

        // Oferta ACEPTADA adicional en el pasado (para ingresos recuperados en el rango).
        $ofertaPasada = OfertaEspera::create([
            'lista_espera_id' => ListaEspera::inRandomOrder()->first()->id,
            'cita_liberada_id' => null,
            'uuid_firma' => (string) Str::uuid(),
            'precio_ofertado_clp' => $servicios->random()->precio_clp,
            'estado' => OfertaEspera::ESTADO_ACEPTADA,
            'expira_en' => $hoy->copy()->subDays(5),
            'resuelta_en' => $hoy->copy()->subDays(5),
            'created_at' => $hoy->copy()->subDays(5),
        ]);

        // Oferta RECHAZADA.
        OfertaEspera::create([
            'lista_espera_id' => ListaEspera::inRandomOrder()->first()->id,
            'cita_liberada_id' => null,
            'uuid_firma' => (string) Str::uuid(),
            'precio_ofertado_clp' => $servicios->random()->precio_clp,
            'estado' => OfertaEspera::ESTADO_RECHAZADA,
            'expira_en' => $hoy->copy()->subDays(10),
            'resuelta_en' => $hoy->copy()->subDays(10),
            'created_at' => $hoy->copy()->subDays(10),
        ]);
    }

    /**
     * @param  array<int, Cliente>  $clientes
     * @param  \Illuminate\Database\Eloquent\Collection<int, Servicio>  $servicios
     */
    private function crearCiclosRetoque(array $clientes, $servicios, $profesionales): void
    {
        $hoy = Carbon::today();

        // Servicios con ciclo de retoque.
        $serviciosConCiclo = $servicios->whereNotNull('ciclo_retoque_dias');

        if ($serviciosConCiclo->isEmpty()) {
            return;
        }

        // Ciclos próximos a vencer (alerta) y ya vencidos.
        $escenarios = [
            ['dias' => 0, 'estado' => CicloRetoque::ESTADO_PENDIENTE_RECORDATORIO],    // hoy
            ['dias' => 1, 'estado' => CicloRetoque::ESTADO_PENDIENTE_RECORDATORIO],    // mañana
            ['dias' => 2, 'estado' => CicloRetoque::ESTADO_PENDIENTE_RECORDATORIO],    // +2 días
            ['dias' => 5, 'estado' => CicloRetoque::ESTADO_RECORDADO],                  // +5 días, recordado
            ['dias' => -3, 'estado' => CicloRetoque::ESTADO_PENDIENTE_RECORDATORIO],   // vencido hace 3 días
            ['dias' => -7, 'estado' => CicloRetoque::ESTADO_PENDIENTE_RECORDATORIO],   // vencido hace 7 días
        ];

        foreach ($escenarios as $idx => $escenario) {
            $cliente = $clientes[array_rand($clientes)];
            $servicio = $serviciosConCiclo->random();
            $profesional = $profesionales->get($idx % $profesionales->count());

            // Cada cita base en un día distinto para evitar colisión de agenda.
            $fechaBase = $hoy->copy()->subDays(20 + $idx);

            $cita = Cita::create([
                'uuid' => (string) Str::uuid(),
                'cliente_id' => $cliente->id,
                'profesional_id' => $profesional->id,
                'servicio_id' => $servicio->id,
                'puesto_id' => $profesional->puesto_id,
                'precio_total_clp' => $servicio->precio_clp,
                'fecha_inicio' => $fechaBase->setTime(10, 0),
                'fecha_fin' => $fechaBase->copy()->addMinutes($servicio->duracion_min),
                'estado' => Cita::ESTADO_FINALIZADA,
            ]);

            CicloRetoque::create([
                'cliente_id' => $cliente->id,
                'cita_id' => $cita->id,
                'servicio_id' => $servicio->id,
                'fecha_estimada' => $hoy->copy()->addDays($escenario['dias']),
                'estado' => $escenario['estado'],
            ]);
        }
    }

    /**
     * @param  array<int, Cliente>  $clientes
     */
    private function crearCorreoLog(array $clientes): void
    {
        $hoy = Carbon::now();
        $tipos = ['CONFIRMACION', 'RECORDATORIO_24H', 'OFERTA_ESPERA', 'RETOQUE'];

        foreach ($tipos as $tipo) {
            for ($i = 0; $i < 3; $i++) {
                $cliente = $clientes[array_rand($clientes)];
                CorreoLog::create([
                    'uuid_firma' => (string) Str::uuid(),
                    'tipo' => $tipo,
                    'destinatario' => $cliente->usuario?->email ?? 'cliente@demo.cl',
                    'origen_tipo' => 'Cita',
                    'origen_id' => Cita::inRandomOrder()->first()?->id,
                    'estado' => $i === 0 ? 'FALLIDO' : 'ENVIADO',
                    'intentos' => $i === 0 ? 3 : 1,
                    'error_msg' => $i === 0 ? 'SMTP connection refused' : null,
                    'enviado_en' => $hoy->copy()->subHours(random_int(1, 72)),
                ]);
            }
        }
    }

    private function crearIncidentes(): void
    {
        $hoy = Carbon::now();
        $tipos = [
            ['tipo' => 'CANCELACION_TARDIA', 'severidad' => 'Media', 'descripcion' => 'Cancelación con menos de 2 horas de aviso.', 'contingencia' => 'Se ofertó el cupo a la lista de espera.'],
            ['tipo' => 'INASISTENCIA', 'severidad' => 'Alta', 'descripcion' => 'Clienta no asistió sin aviso previo.', 'contingencia' => 'Se liberó el puesto y se ofertó a lista de espera.'],
            ['tipo' => 'OFERTA_EXPIRADA', 'severidad' => 'Baja', 'descripcion' => 'Oferta de lista de espera expiró sin respuesta.', 'contingencia' => 'Se reofertó al siguiente cliente en cola.'],
            ['tipo' => 'FALLA_CORREO', 'severidad' => 'Media', 'descripcion' => 'No se pudo enviar correo de confirmación.', 'contingencia' => 'Se reintentó 3 veces; se registró incidente.'],
            ['tipo' => 'OTRO', 'severidad' => 'Baja', 'descripcion' => 'Ajuste de horario por solicitud de clienta.', 'contingencia' => 'Se reprogramó sin penalización.'],
        ];

        foreach ($tipos as $i => $data) {
            RegistroIncidente::create([
                'tipo' => $data['tipo'],
                'severidad' => $data['severidad'],
                'descripcion' => $data['descripcion'],
                'entidad_ref_tipo' => 'Cita',
                'entidad_ref_id' => Cita::inRandomOrder()->first()?->id,
                'accion_contingencia' => $data['contingencia'],
                'usuario_id' => User::where('rol', 'ADMIN')->first()?->id,
                'created_at' => $hoy->copy()->subDays($i * 2),
            ]);
        }
    }
}
