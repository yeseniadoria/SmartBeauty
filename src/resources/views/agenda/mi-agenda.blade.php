@extends('layouts.app')

@section('title', 'Mi agenda')


@section('content')
    @php
        $estados = [
            'PENDIENTE_CONFIRMACION' => ['Pendiente', 'bg-amber-100 text-amber-700'],
            'CONFIRMADA' => ['Confirmada', 'bg-emerald-100 text-emerald-700'],
            'EN_ATENCION' => ['En atención', 'bg-sky-100 text-sky-700'],
            'FINALIZADA' => ['Finalizada', 'bg-slate-200 text-slate-700'],
            'CANCELADA_A_TIEMPO' => ['Cancelada', 'bg-slate-200 text-slate-600'],
            'CANCELACION_TARDIA' => ['Cancelación tardía', 'bg-orange-100 text-orange-700'],
            'NO_SHOW' => ['No asistió', 'bg-red-100 text-red-700'],
        ];
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Mi agenda</h1>
        <p class="text-sm text-slate-500">
            Próximos bloques asignados
            @if ($profesional && $profesional->especialidad)
                · {{ $profesional->especialidad }}
            @endif
        </p>
    </div>

    @if ($errors->has('atencion'))
        <div role="alert" class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errors->first('atencion') }}
        </div>
    @endif

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-4 py-3 font-semibold">Fecha y hora</th>
                    <th class="px-4 py-3 font-semibold">Clienta</th>
                    <th class="px-4 py-3 font-semibold">Servicio</th>
                    <th class="px-4 py-3 font-semibold">Puesto</th>
                    <th class="px-4 py-3 font-semibold">Estado</th>
                    <th class="px-4 py-3 font-semibold">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($citas as $cita)
                    @php $estado = $estados[$cita->estado] ?? [$cita->estado, 'bg-slate-200 text-slate-700']; @endphp
                    <tr>
                        <td class="px-4 py-3">
                            <span class="font-medium text-slate-900">{{ $cita->fecha_inicio->format('d/m/Y') }}</span>
                            <span class="mt-0.5 block text-xs text-slate-500">
                                {{ $cita->fecha_inicio->format('H:i') }} – {{ $cita->fecha_fin->format('H:i') }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $cita->cliente?->usuario?->nombre ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="font-medium text-slate-900">{{ $cita->servicio?->nombre }}</span>
                            @if ($cita->adicionales->isNotEmpty())
                                <span class="mt-0.5 block text-xs text-slate-500">
                                    + {{ $cita->adicionales->map(fn ($a) => $a->adicional?->nombre)->filter()->join(', ') }}
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $cita->puesto?->nombre ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $estado[1] }}">
                                {{ $estado[0] }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $puedeIniciar = $cita->estado === \App\Models\Cita::ESTADO_CONFIRMADA;
                                $puedeFinalizar = $cita->estado === \App\Models\Cita::ESTADO_EN_ATENCION;
                                $puedeNoShow = in_array($cita->estado, [
                                    \App\Models\Cita::ESTADO_PENDIENTE_CONFIRMACION,
                                    \App\Models\Cita::ESTADO_CONFIRMADA,
                                ], true);
                            @endphp
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($puedeIniciar)
                                    <form method="POST" action="{{ route('atenciones.iniciar', $cita) }}">
                                        @csrf
                                        <button type="submit"
                                                class="rounded-md bg-sky-600 px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-sky-700">
                                            Iniciar
                                        </button>
                                    </form>
                                @endif

                                @if ($puedeFinalizar)
                                    <form method="POST" action="{{ route('atenciones.finalizar', $cita) }}">
                                        @csrf
                                        <button type="submit"
                                                class="rounded-md bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-emerald-700">
                                            Finalizar
                                        </button>
                                    </form>
                                @endif

                                @if ($puedeNoShow)
                                    <form method="POST" action="{{ route('atenciones.no-show', $cita) }}"
                                          onsubmit="return confirm('¿Confirmas que la clienta no se presentó?')">
                                        @csrf
                                        <button type="submit"
                                                class="rounded-md border border-red-200 px-2.5 py-1 text-xs font-semibold text-red-700 transition hover:bg-red-50">
                                            No asistió
                                        </button>
                                    </form>
                                @endif

                                @unless ($puedeIniciar || $puedeFinalizar || $puedeNoShow)
                                    <span class="text-xs text-slate-400">—</span>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                            No tienes bloques asignados próximos.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="mt-4 text-xs text-slate-400">
        Registra el avance de cada bloque: inicia la atención, finalízala al terminar o marca la inasistencia. Al finalizar, se proyecta el ciclo de retoque del servicio.
    </p>
@endsection
