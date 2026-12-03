@extends('layouts.app')

@section('title', 'Lista de espera')


@section('content')
    @php
        $etiquetasCola = [
            'EN_COLA' => ['En cola', 'bg-slate-200 text-slate-700'],
            'OFERTADO' => ['Ofertado', 'bg-amber-100 text-amber-700'],
            'EXPIRADO' => ['Expirado', 'bg-red-100 text-red-700'],
            'CONFIRMADO' => ['Confirmado', 'bg-emerald-100 text-emerald-700'],
            'RETIRADO' => ['Retirado', 'bg-slate-200 text-slate-600'],
        ];
        $etiquetasOferta = [
            'ENVIADA' => ['Enviada', 'bg-amber-100 text-amber-700'],
            'ACEPTADA' => ['Aceptada', 'bg-emerald-100 text-emerald-700'],
            'RECHAZADA' => ['Rechazada', 'bg-slate-200 text-slate-600'],
            'EXPIRADA' => ['Expirada', 'bg-red-100 text-red-700'],
        ];
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Lista de espera</h1>
        <p class="text-sm text-slate-500">
            Cola de reasignación y ofertas de cupo liberados por cancelación (ventana de {{ \App\Models\Configuracion::obtener('WAITLIST_OFFER_MINUTES', 15) }} min).
        </p>
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.lista-espera.index') }}"
           class="rounded-md border px-3 py-1.5 text-xs font-semibold {{ $estado === null ? 'border-pink-300 bg-pink-50 text-pink-700' : 'border-slate-300 text-slate-600 hover:bg-slate-50' }}">
            Todos
        </a>
        @foreach ($estados as $clave)
            <a href="{{ route('admin.lista-espera.index', ['estado' => $clave]) }}"
               class="rounded-md border px-3 py-1.5 text-xs font-semibold {{ $estado === $clave ? 'border-pink-300 bg-pink-50 text-pink-700' : 'border-slate-300 text-slate-600 hover:bg-slate-50' }}">
                {{ $etiquetasCola[$clave][0] }}
            </a>
        @endforeach
    </div>

    <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Cola de espera</h2>
    <div class="mb-8 overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-4 py-3 font-semibold">Orden</th>
                    <th class="px-4 py-3 font-semibold">Clienta</th>
                    <th class="px-4 py-3 font-semibold">Servicio</th>
                    <th class="px-4 py-3 font-semibold">Fecha objetivo</th>
                    <th class="px-4 py-3 font-semibold">Estado</th>
                    <th class="px-4 py-3 font-semibold">Oferta expira</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($inscripciones as $inscripcion)
                    @php $etiqueta = $etiquetasCola[$inscripcion->estado] ?? [$inscripcion->estado, 'bg-slate-200 text-slate-700']; @endphp
                    <tr>
                        <td class="px-4 py-3 text-slate-600">{{ $inscripcion->orden ?? '—' }}</td>
                        <td class="px-4 py-3 font-medium text-slate-900">
                            {{ $inscripcion->cliente?->usuario?->nombre ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $inscripcion->servicio?->nombre ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $inscripcion->fecha_objetivo?->format('d/m/Y') ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $etiqueta[1] }}">
                                {{ $etiqueta[0] }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <x-date-time-cell :value="$inscripcion->oferta_expira_en" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                            No hay inscripciones en la lista de espera.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Ofertas de cupo</h2>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-4 py-3 font-semibold">Clienta</th>
                    <th class="px-4 py-3 font-semibold">Servicio</th>
                    <th class="px-4 py-3 font-semibold">Cupo liberado</th>
                    <th class="px-4 py-3 font-semibold">Precio ofertado</th>
                    <th class="px-4 py-3 font-semibold">Estado</th>
                    <th class="px-4 py-3 font-semibold">Expira / resuelta</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($ofertas as $oferta)
                    @php $etiqueta = $etiquetasOferta[$oferta->estado] ?? [$oferta->estado, 'bg-slate-200 text-slate-700']; @endphp
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">
                            {{ $oferta->listaEspera?->cliente?->usuario?->nombre ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $oferta->listaEspera?->servicio?->nombre ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">
                            @if ($oferta->cita)
                                <x-date-time-cell :value="$oferta->cita->fecha_inicio" />
                                <span class="mt-0.5 block text-xs text-slate-500">
                                    {{ $oferta->cita->profesional?->usuario?->nombre ?? '—' }}
                                </span>
                            @else
                                —
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                            ${{ number_format($oferta->precio_ofertado_clp, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $etiqueta[1] }}">
                                {{ $etiqueta[0] }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @if ($oferta->resuelta_en)
                                <x-date-time-cell :value="$oferta->resuelta_en" />
                                <span class="block text-xs text-slate-500">Resuelta</span>
                            @elseif ($oferta->expira_en)
                                <x-date-time-cell :value="$oferta->expira_en" />
                                <span class="block text-xs text-slate-500">Expira</span>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                            No hay ofertas de cupo registradas.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
