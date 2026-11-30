@extends('layouts.app')

@section('title', 'Ficha de clienta')


@section('content')
    @php
        $etiquetasCita = [
            'PENDIENTE_CONFIRMACION' => ['Pendiente', 'bg-amber-100 text-amber-700'],
            'CONFIRMADA' => ['Confirmada', 'bg-emerald-100 text-emerald-700'],
            'EN_ATENCION' => ['En atención', 'bg-sky-100 text-sky-700'],
            'FINALIZADA' => ['Finalizada', 'bg-slate-200 text-slate-600'],
            'CANCELADA_A_TIEMPO' => ['Cancelada', 'bg-slate-200 text-slate-600'],
            'CANCELACION_TARDIA' => ['Cancelación tardía', 'bg-red-100 text-red-700'],
            'NO_SHOW' => ['No asistió', 'bg-red-100 text-red-700'],
        ];
        $etiquetasCiclo = [
            'PENDIENTE_RECORDATORIO' => ['Pendiente', 'bg-amber-100 text-amber-700'],
            'RECORDADO' => ['Recordado', 'bg-emerald-100 text-emerald-700'],
            'ATENDIDO' => ['Atendido', 'bg-sky-100 text-sky-700'],
            'DESCARTADO' => ['Descartado', 'bg-slate-200 text-slate-600'],
        ];
        $etiquetasIncidente = [
            'CANCELACION_TARDIA' => 'Cancelación tardía',
            'FALLA_CORREO' => 'Falla de correo',
            'INASISTENCIA' => 'Inasistencia',
            'COLISION_AGENDA' => 'Colisión de agenda',
            'OFERTA_EXPIRADA' => 'Oferta expirada',
            'OTRO' => 'Otro',
        ];
    @endphp

    <div class="mb-6">
        <a href="{{ route('admin.clientes.index') }}" class="text-sm font-medium text-pink-700 hover:text-pink-800">
            ← Volver al listado
        </a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">
            {{ $cliente->usuario?->nombre ?? 'Clienta #'.$cliente->id }}
        </h1>
        <p class="text-sm text-slate-500">
            {{ $cliente->usuario?->email ?? '—' }}
            · Teléfono {{ $cliente->telefono_enmascarado ?? 'no registrado' }}
        </p>
    </div>

    @if ($cliente->observaciones)
        <div class="mb-6 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <h2 class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-500">Observaciones</h2>
            <p class="text-sm text-slate-700">{{ $cliente->observaciones }}</p>
        </div>
    @endif

    <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Historial de citas</h2>
    <div class="mb-8 overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-4 py-3 font-semibold">Fecha y hora</th>
                    <th class="px-4 py-3 font-semibold">Servicio</th>
                    <th class="px-4 py-3 font-semibold">Profesional</th>
                    <th class="px-4 py-3 font-semibold">Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($citas as $cita)
                    @php $etiqueta = $etiquetasCita[$cita->estado] ?? [$cita->estado, 'bg-slate-200 text-slate-700']; @endphp
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                            {{ $cita->fecha_inicio->format('d/m/Y H:i') }}
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $cita->servicio?->nombre ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $cita->profesional?->usuario?->nombre ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $etiqueta[1] }}">
                                {{ $etiqueta[0] }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-10 text-center text-slate-500">
                            La clienta no registra citas.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Ciclos de retoque</h2>
    <div class="mb-8 overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-4 py-3 font-semibold">Fecha estimada</th>
                    <th class="px-4 py-3 font-semibold">Servicio</th>
                    <th class="px-4 py-3 font-semibold">Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($ciclos as $ciclo)
                    @php $etiqueta = $etiquetasCiclo[$ciclo->estado] ?? [$ciclo->estado, 'bg-slate-200 text-slate-700']; @endphp
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                            {{ $ciclo->fecha_estimada?->format('d/m/Y') ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $ciclo->servicio?->nombre ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $etiqueta[1] }}">
                                {{ $etiqueta[0] }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-4 py-10 text-center text-slate-500">
                            No hay ciclos de retoque proyectados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Incidentes asociados</h2>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-4 py-3 font-semibold">Fecha</th>
                    <th class="px-4 py-3 font-semibold">Tipo</th>
                    <th class="px-4 py-3 font-semibold">Severidad</th>
                    <th class="px-4 py-3 font-semibold">Descripción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($incidentes as $incidente)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                            {{ $incidente->created_at?->format('d/m/Y H:i') ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ $etiquetasIncidente[$incidente->tipo] ?? $incidente->tipo }}
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $incidente->severidad }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $incidente->descripcion ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-10 text-center text-slate-500">
                            No hay incidentes asociados a las citas de esta clienta.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
