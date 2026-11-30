@extends('layouts.app')

@section('title', 'Panel')


@section('content')
    @php
        $estadosCita = [
            \App\Models\Cita::ESTADO_PENDIENTE_CONFIRMACION => ['Pendiente', 'bg-amber-100 text-amber-700'],
            \App\Models\Cita::ESTADO_CONFIRMADA => ['Confirmada', 'bg-emerald-100 text-emerald-700'],
            \App\Models\Cita::ESTADO_EN_ATENCION => ['En atención', 'bg-sky-100 text-sky-700'],
            \App\Models\Cita::ESTADO_FINALIZADA => ['Finalizada', 'bg-slate-100 text-slate-600'],
        ];
    @endphp

    @if ($usuario->esAdmin())
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-pink-700">Resumen operativo · {{ $fechaHoy->format('d/m/Y') }}</p>
                <h1 class="mt-1 text-2xl font-semibold text-slate-900">Hola, {{ $usuario->nombre }}</h1>
                <p class="mt-1 text-sm text-slate-500">Esto es lo que ocurre hoy en el salón.</p>
            </div>
            <a href="{{ route('admin.agenda.index') }}"
               class="inline-flex items-center justify-center rounded-md bg-pink-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-pink-700">
                Ver agenda completa
            </a>
        </div>

        <div class="mb-8 grid gap-4 sm:grid-cols-3">
            <a href="{{ route('admin.agenda.index') }}"
               class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-pink-300">
                <p class="text-sm font-medium text-slate-500">Citas de hoy</p>
                <p class="mt-2 text-3xl font-semibold text-slate-900">{{ $totalCitasHoy }}</p>
                <p class="mt-1 text-xs text-slate-500">Citas que ocupan un espacio de agenda</p>
            </a>
            <a href="{{ route('admin.agenda.index', ['estado' => \App\Models\Cita::ESTADO_PENDIENTE_CONFIRMACION]) }}"
               class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-amber-300">
                <p class="text-sm font-medium text-slate-500">Por confirmar hoy</p>
                <p class="mt-2 text-3xl font-semibold text-slate-900">{{ $confirmacionesPendientes }}</p>
                <p class="mt-1 text-xs text-slate-500">Requieren seguimiento</p>
            </a>
            <a href="{{ route('admin.lista-espera.index') }}"
               class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-violet-300">
                <p class="text-sm font-medium text-slate-500">Lista de espera activa</p>
                <p class="mt-2 text-3xl font-semibold text-slate-900">{{ $personasEnEspera }}</p>
                <p class="mt-1 text-xs text-slate-500">Clientas en cola o con oferta vigente</p>
            </a>
        </div>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-semibold text-slate-900">Agenda de hoy</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Próximas citas y atenciones del día</p>
                </div>
                <a href="{{ route('admin.lista-espera.index') }}"
                   class="text-sm font-medium text-pink-700 hover:text-pink-800">Revisar lista de espera</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($citasHoy as $cita)
                    @php $estado = $estadosCita[$cita->estado] ?? [$cita->estado, 'bg-slate-100 text-slate-600']; @endphp
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                        <div class="flex min-w-0 items-start gap-4">
                            <span class="shrink-0 pt-0.5 text-sm font-semibold text-slate-700">
                                {{ $cita->fecha_inicio->format('H:i') }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate font-medium text-slate-900">{{ $cita->cliente?->usuario?->nombre ?? 'Clienta' }}</p>
                                <p class="mt-0.5 truncate text-sm text-slate-500">
                                    {{ $cita->servicio?->nombre ?? 'Servicio' }}
                                    · {{ $cita->profesional?->usuario?->nombre ?? 'Sin profesional' }}
                                </p>
                            </div>
                        </div>
                        <span class="inline-flex shrink-0 rounded-full px-2.5 py-1 text-xs font-medium {{ $estado[1] }}">
                            {{ $estado[0] }}
                        </span>
                    </div>
                @empty
                    <p class="px-5 py-10 text-center text-sm text-slate-500">No hay citas agendadas para hoy.</p>
                @endforelse
            </div>
        </section>
    @elseif ($usuario->esProfesional())
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-violet-700">Tu jornada · {{ $fechaHoy->format('d/m/Y') }}</p>
                <h1 class="mt-1 text-2xl font-semibold text-slate-900">Hola, {{ $usuario->nombre }}</h1>
                <p class="mt-1 text-sm text-slate-500">Aquí tienes tus citas de hoy.</p>
            </div>
            <a href="{{ route('agenda.index') }}"
               class="inline-flex items-center justify-center rounded-md bg-violet-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-violet-700">
                Abrir mi agenda
            </a>
        </div>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Mis citas de hoy</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($citasHoy as $cita)
                    @php $estado = $estadosCita[$cita->estado] ?? [$cita->estado, 'bg-slate-100 text-slate-600']; @endphp
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                        <div class="flex min-w-0 items-start gap-4">
                            <span class="shrink-0 pt-0.5 text-sm font-semibold text-slate-700">
                                {{ $cita->fecha_inicio->format('H:i') }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate font-medium text-slate-900">{{ $cita->cliente?->usuario?->nombre ?? 'Clienta' }}</p>
                                <p class="mt-0.5 truncate text-sm text-slate-500">{{ $cita->servicio?->nombre ?? 'Servicio' }}</p>
                            </div>
                        </div>
                        <span class="inline-flex shrink-0 rounded-full px-2.5 py-1 text-xs font-medium {{ $estado[1] }}">
                            {{ $estado[0] }}
                        </span>
                    </div>
                @empty
                    <p class="px-5 py-10 text-center text-sm text-slate-500">No tienes citas agendadas para hoy.</p>
                @endforelse
            </div>
        </section>
    @else
        <div class="mb-8">
            <p class="text-sm font-medium text-sky-700">Tu espacio de belleza</p>
            <h1 class="mt-1 text-2xl font-semibold text-slate-900">Hola, {{ $usuario->nombre }}</h1>
            <p class="mt-1 text-sm text-slate-500">Revisa tu próxima visita o encuentra una hora para ti.</p>
        </div>

        @if ($proximaCita)
            @php $estado = $estadosCita[$proximaCita->estado] ?? [$proximaCita->estado, 'bg-slate-100 text-slate-600']; @endphp
            <section class="mb-6 rounded-xl border border-pink-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-wide text-pink-700">Tu próxima cita</p>
                        <h2 class="mt-2 text-xl font-semibold text-slate-900">{{ $proximaCita->servicio?->nombre ?? 'Atención' }}</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $proximaCita->fecha_inicio->format('d/m/Y · H:i') }}
                            @if ($proximaCita->profesional?->usuario)
                                · {{ $proximaCita->profesional->usuario->nombre }}
                            @endif
                        </p>
                    </div>
                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $estado[1] }}">
                        {{ $estado[0] }}
                    </span>
                </div>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('mis-citas.index') }}"
                       class="inline-flex items-center justify-center rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Ver mis citas
                    </a>
                    <a href="{{ route('reservar.index') }}"
                       class="inline-flex items-center justify-center rounded-md bg-pink-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-pink-700">
                        Reservar otra hora
                    </a>
                </div>
            </section>
        @else
            <section class="mb-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">Aún no tienes una cita próxima</h2>
                <p class="mt-1 text-sm text-slate-500">Puedes reservar una hora o revisar si tienes una solicitud en lista de espera.</p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('reservar.index') }}"
                       class="inline-flex items-center justify-center rounded-md bg-pink-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-pink-700">
                        Reservar una hora
                    </a>
                    <a href="{{ route('lista-espera.index') }}"
                       class="inline-flex items-center justify-center rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Ver lista de espera
                    </a>
                </div>
            </section>
        @endif

        <a href="{{ route('mis-citas.index') }}" class="text-sm font-medium text-pink-700 hover:text-pink-800">
            Consultar historial de citas
        </a>
    @endif
@endsection
