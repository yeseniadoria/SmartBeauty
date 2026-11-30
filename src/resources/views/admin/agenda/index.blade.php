@extends('layouts.app')

@section('title', 'Agenda del negocio')


@section('content')
    @php
        $etiquetas = [
            'PENDIENTE_CONFIRMACION' => ['Pendiente', 'bg-amber-100 text-amber-700'],
            'CONFIRMADA' => ['Confirmada', 'bg-emerald-100 text-emerald-700'],
            'EN_ATENCION' => ['En atención', 'bg-sky-100 text-sky-700'],
            'FINALIZADA' => ['Finalizada', 'bg-slate-200 text-slate-600'],
            'CANCELADA_A_TIEMPO' => ['Cancelada', 'bg-slate-200 text-slate-600'],
            'CANCELACION_TARDIA' => ['Cancelación tardía', 'bg-red-100 text-red-700'],
            'NO_SHOW' => ['No asistió', 'bg-red-100 text-red-700'],
        ];
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Agenda</h1>
        <p class="text-sm text-slate-500">
            Todas las citas del salón en el rango seleccionado, con supervisión y acciones administrativas.
        </p>
    </div>

    @if ($errors->has('agenda'))
        <div role="alert" class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errors->first('agenda') }}
        </div>
    @endif

    <form method="GET" action="{{ route('admin.agenda.index') }}"
          class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <label class="flex flex-col gap-1 text-xs font-semibold uppercase tracking-wide text-slate-500">
            Desde
            <input type="date" name="desde" value="{{ $desde }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-normal text-slate-700">
        </label>
        <label class="flex flex-col gap-1 text-xs font-semibold uppercase tracking-wide text-slate-500">
            Hasta
            <input type="date" name="hasta" value="{{ $hasta }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-normal text-slate-700">
        </label>
        <label class="flex flex-col gap-1 text-xs font-semibold uppercase tracking-wide text-slate-500">
            Profesional
            <select name="profesional_id" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-normal normal-case text-slate-700">
                <option value="">Todas</option>
                @foreach ($profesionales as $profesional)
                    <option value="{{ $profesional->id }}" @selected($profesionalId === $profesional->id)>
                        {{ $profesional->usuario?->nombre ?? 'Profesional #'.$profesional->id }}
                    </option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1 text-xs font-semibold uppercase tracking-wide text-slate-500">
            Estado
            <select name="estado" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-normal normal-case text-slate-700">
                <option value="">Todos</option>
                @foreach ($estados as $clave)
                    <option value="{{ $clave }}" @selected($estado === $clave)>{{ $etiquetas[$clave][0] }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="rounded-md bg-pink-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-pink-700">
            Filtrar
        </button>
        <a href="{{ route('admin.agenda.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
            Limpiar
        </a>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-4 py-3 font-semibold">Fecha y hora</th>
                    <th class="px-4 py-3 font-semibold">Clienta</th>
                    <th class="px-4 py-3 font-semibold">Servicio</th>
                    <th class="px-4 py-3 font-semibold">Profesional</th>
                    <th class="px-4 py-3 font-semibold">Estado</th>
                    <th class="px-4 py-3 font-semibold">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($citas as $cita)
                    @php
                        $etiqueta = $etiquetas[$cita->estado] ?? [$cita->estado, 'bg-slate-200 text-slate-700'];
                        $esActiva = in_array($cita->estado, [
                            \App\Models\Cita::ESTADO_PENDIENTE_CONFIRMACION,
                            \App\Models\Cita::ESTADO_CONFIRMADA,
                        ], true);
                        // La administración puede cancelar cualquier cita aún no ocurrida,
                        // sin importar su estado (pendiente, confirmada o en atención).
                        $puedeCancelar = $cita->fecha_inicio->isFuture()
                            && in_array($cita->estado, \App\Models\Cita::ESTADOS_CANCELABLES_ADMIN, true);
                    @endphp
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                            {{ $cita->fecha_inicio->format('d/m/Y H:i') }}
                        </td>
                        <td class="px-4 py-3 font-medium text-slate-900">
                            {{ $cita->cliente?->usuario?->nombre ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $cita->servicio?->nombre ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ $cita->profesional?->usuario?->nombre ?? '—' }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $etiqueta[1] }}">
                                {{ $etiqueta[0] }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($puedeCancelar)
                                    <form method="POST" action="{{ route('admin.agenda.cancelar', $cita) }}"
                                          onsubmit="return confirm('¿Cancelar esta cita? El cupo se ofertará a la lista de espera.')">
                                        @csrf
                                        <button type="submit"
                                                class="rounded-md border border-slate-300 px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                            Cancelar
                                        </button>
                                    </form>
                                @endif

                                @if ($esActiva)
                                    <form method="POST" action="{{ route('admin.agenda.no-show', $cita) }}"
                                          onsubmit="return confirm('¿Confirmas que la clienta no se presentó?')">
                                        @csrf
                                        <button type="submit"
                                                class="rounded-md border border-red-200 px-2.5 py-1 text-xs font-semibold text-red-700 transition hover:bg-red-50">
                                            No asistió
                                        </button>
                                    </form>
                                @endif

                                @unless ($puedeCancelar || $esActiva)
                                    <span class="text-xs text-slate-400">—</span>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                            No hay citas para los filtros seleccionados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
