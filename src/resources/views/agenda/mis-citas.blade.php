@extends('layouts.app')

@section('title', 'Mis citas')

@section('nav')
    <a href="{{ route('reservar.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Reservar</a>
    <a href="{{ route('mis-citas.index') }}" class="rounded-md bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-900">Mis citas</a>
    <a href="{{ route('lista-espera.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Lista de espera</a>
@endsection

@section('content')
    @php
        $estados = [
            'PENDIENTE_CONFIRMACION' => ['Pendiente de confirmación', 'bg-amber-100 text-amber-700'],
            'CONFIRMADA' => ['Confirmada', 'bg-emerald-100 text-emerald-700'],
            'EN_ATENCION' => ['En atención', 'bg-sky-100 text-sky-700'],
            'FINALIZADA' => ['Finalizada', 'bg-slate-200 text-slate-700'],
            'CANCELADA_A_TIEMPO' => ['Cancelada', 'bg-slate-200 text-slate-600'],
            'CANCELACION_TARDIA' => ['Cancelación tardía', 'bg-orange-100 text-orange-700'],
            'NO_SHOW' => ['No asistió', 'bg-red-100 text-red-700'],
        ];
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Mis citas</h1>
            <p class="text-sm text-slate-500">Historial y estado de tus reservas.</p>
        </div>
        <a href="{{ route('reservar.index') }}"
           class="rounded-md bg-pink-600 px-3 py-2 text-sm font-semibold text-white hover:bg-pink-700">
            Reservar otra hora
        </a>
    </div>

    @if ($errors->has('cita') || $errors->has('motivo'))
        <div role="alert" class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errors->first('cita') ?: $errors->first('motivo') }}
        </div>
    @endif

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-4 py-3 font-semibold">Fecha y hora</th>
                    <th class="px-4 py-3 font-semibold">Servicio</th>
                    <th class="px-4 py-3 font-semibold">Especialista</th>
                    <th class="px-4 py-3 font-semibold">Total</th>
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
                        <td class="px-4 py-3">
                            <span class="font-medium text-slate-900">{{ $cita->servicio?->nombre }}</span>
                            @if ($cita->adicionales->isNotEmpty())
                                <span class="mt-0.5 block text-xs text-slate-500">
                                    + {{ $cita->adicionales->map(fn ($a) => $a->adicional?->nombre)->filter()->join(', ') }}
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $cita->profesional?->usuario?->nombre ?? '—' }}</td>
                        <td class="px-4 py-3">${{ number_format($cita->precio_total_clp, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $estado[1] }}">
                                {{ $estado[0] }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $puedeReenviar = $cita->estado === \App\Models\Cita::ESTADO_PENDIENTE_CONFIRMACION
                                    && $cita->fecha_inicio->isFuture();
                                $puedeCancelar = in_array($cita->estado, [
                                    \App\Models\Cita::ESTADO_PENDIENTE_CONFIRMACION,
                                    \App\Models\Cita::ESTADO_CONFIRMADA,
                                ], true) && $cita->fecha_inicio->isFuture();
                            @endphp
                            <div class="flex min-w-52 flex-col gap-2">
                                @if ($puedeReenviar)
                                    <form method="POST" action="{{ route('citas.confirmacion.reenviar', $cita->uuid) }}">
                                        @csrf
                                        <button type="submit"
                                                class="w-full rounded-md border border-pink-200 bg-pink-50 px-3 py-1.5 text-xs font-semibold text-pink-700 transition hover:bg-pink-100">
                                            Reenviar correo de confirmación
                                        </button>
                                    </form>
                                @endif

                                @if ($puedeCancelar)
                                    <form method="POST" action="{{ route('citas.cancelar', $cita->uuid) }}"
                                          onsubmit="return confirm('¿Confirmas que deseas cancelar esta cita?')"
                                          class="flex flex-col gap-2">
                                        @csrf
                                        <input type="text" name="motivo" maxlength="255"
                                               placeholder="Motivo (opcional)"
                                               value="{{ old('motivo') }}"
                                               class="rounded-md border border-slate-300 px-2 py-1.5 text-xs">
                                        <button type="submit"
                                                class="rounded-md border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-50">
                                            Cancelar cita
                                        </button>
                                    </form>
                                @endif

                                @unless ($puedeReenviar || $puedeCancelar)
                                    <span class="text-xs text-slate-400">—</span>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                            Aún no tienes citas agendadas.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="mt-4 text-xs text-slate-400">
        Las cancelaciones se clasifican según la anticipación mínima configurable de dos horas.
    </p>
@endsection
