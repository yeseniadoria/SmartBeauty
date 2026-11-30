@extends('layouts.app')

@section('title', 'Incidentes operacionales')

@section('nav')
    <a href="{{ route('admin.servicios.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Catálogo</a>
    <a href="{{ route('admin.adicionales.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Adicionales</a>
    <a href="{{ route('admin.puestos.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Puestos</a>
    <a href="{{ route('admin.retoques.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Retoques</a>
    <a href="{{ route('admin.incidentes.index') }}" class="rounded-md bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-900">Incidentes</a>
@endsection

@section('content')
    @php
        $etiquetasSeveridad = [
            'Baja' => 'bg-slate-200 text-slate-700',
            'Media' => 'bg-amber-100 text-amber-700',
            'Alta' => 'bg-red-100 text-red-700',
        ];
        $etiquetasTipo = [
            'CANCELACION_TARDIA' => 'Cancelación tardía',
            'FALLA_CORREO' => 'Falla de correo',
            'INASISTENCIA' => 'Inasistencia',
            'COLISION_AGENDA' => 'Colisión de agenda',
            'OFERTA_EXPIRADA' => 'Oferta expirada',
            'OTRO' => 'Otro',
        ];
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Incidentes operacionales</h1>
        <p class="text-sm text-slate-500">
            Bitácora inmutable de eventos disruptivos. Solo lectura: las entradas no pueden editarse ni eliminarse.
        </p>
    </div>

    <x-admin-tabs activa="incidentes" />

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.incidentes.index') }}"
           class="rounded-md border px-3 py-1.5 text-xs font-semibold {{ $severidad === null ? 'border-pink-300 bg-pink-50 text-pink-700' : 'border-slate-300 text-slate-600 hover:bg-slate-50' }}">
            Todas las severidades
        </a>
        @foreach ($severidades as $clave)
            <a href="{{ route('admin.incidentes.index', array_filter(['severidad' => $clave, 'tipo' => $tipo, 'desde' => $desde, 'hasta' => $hasta])) }}"
               class="rounded-md border px-3 py-1.5 text-xs font-semibold {{ $severidad === $clave ? 'border-pink-300 bg-pink-50 text-pink-700' : 'border-slate-300 text-slate-600 hover:bg-slate-50' }}">
                {{ $clave }}
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.incidentes.index') }}"
          class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <label class="flex flex-col gap-1 text-xs font-semibold uppercase tracking-wide text-slate-500">
            Tipo
            <select name="tipo" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-normal normal-case text-slate-700">
                <option value="">Todos</option>
                @foreach ($tipos as $clave)
                    <option value="{{ $clave }}" @selected($tipo === $clave)>{{ $etiquetasTipo[$clave] }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1 text-xs font-semibold uppercase tracking-wide text-slate-500">
            Desde
            <input type="date" name="desde" value="{{ $desde }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-normal text-slate-700">
        </label>
        <label class="flex flex-col gap-1 text-xs font-semibold uppercase tracking-wide text-slate-500">
            Hasta
            <input type="date" name="hasta" value="{{ $hasta }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-normal text-slate-700">
        </label>
        @if ($severidad)
            <input type="hidden" name="severidad" value="{{ $severidad }}">
        @endif
        <button type="submit" class="rounded-md bg-pink-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-pink-700">
            Filtrar
        </button>
        <a href="{{ route('admin.incidentes.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
            Limpiar
        </a>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-4 py-3 font-semibold">Fecha y hora</th>
                    <th class="px-4 py-3 font-semibold">Tipo</th>
                    <th class="px-4 py-3 font-semibold">Severidad</th>
                    <th class="px-4 py-3 font-semibold">Descripción</th>
                    <th class="px-4 py-3 font-semibold">Acción de contingencia</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($incidentes as $incidente)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                            {{ $incidente->created_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="px-4 py-3 font-medium text-slate-900">
                            {{ $etiquetasTipo[$incidente->tipo] ?? $incidente->tipo }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $etiquetasSeveridad[$incidente->severidad] ?? 'bg-slate-200 text-slate-700' }}">
                                {{ $incidente->severidad }}
                            </span>
                        </td>
                        <td class="max-w-sm px-4 py-3 text-slate-600">{{ $incidente->descripcion }}</td>
                        <td class="max-w-sm px-4 py-3 text-slate-600">{{ $incidente->accion_contingencia }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                            No hay incidentes registrados para los filtros seleccionados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
