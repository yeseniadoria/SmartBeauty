@extends('layouts.app')

@section('title', 'Rendimiento y ocupación')

@section('nav')
    <a href="{{ route('admin.dashboard.index') }}" class="rounded-md bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-900">Rendimiento</a>
    <a href="{{ route('admin.servicios.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Catálogo</a>
    <a href="{{ route('admin.puestos.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Puestos</a>
    <a href="{{ route('admin.incidentes.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Incidentes</a>
@endsection

@section('content')
    @php
        $porcentajeOcupacion = min(100, $metricas['ocupacion_efectiva']);
        $porcentajeNoShow = min(100, $metricas['no_show_rate']);
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Rendimiento y ocupación</h1>
        <p class="text-sm text-slate-500">
            Métricas agregadas entre {{ $metricas['desde']->format('d/m/Y') }} y {{ $metricas['hasta']->format('d/m/Y') }}.
        </p>
    </div>

    <x-admin-tabs activa="dashboard" />

    <form method="GET" action="{{ route('admin.dashboard.index') }}"
          class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <label class="flex flex-col gap-1 text-xs font-semibold uppercase tracking-wide text-slate-500">
            Desde
            <input type="date" name="desde" value="{{ $desde }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-normal text-slate-700">
        </label>
        <label class="flex flex-col gap-1 text-xs font-semibold uppercase tracking-wide text-slate-500">
            Hasta
            <input type="date" name="hasta" value="{{ $hasta }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-normal text-slate-700">
        </label>
        <button type="submit" class="rounded-md bg-pink-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-pink-700">
            Aplicar rango
        </button>
    </form>

    <div class="mb-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ocupación efectiva</p>
            <p class="mt-2 text-3xl font-semibold text-slate-900">{{ number_format($metricas['ocupacion_efectiva'], 2) }}%</p>
            <p class="mt-1 text-xs text-slate-500">
                {{ number_format($metricas['horas_agendadas'], 2) }} h agendadas de {{ number_format($metricas['capacidad_horas'], 2) }} h disponibles
            </p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tasa de inasistencia</p>
            <p class="mt-2 text-3xl font-semibold text-slate-900">{{ number_format($metricas['no_show_rate'], 2) }}%</p>
            <p class="mt-1 text-xs text-slate-500">
                {{ $metricas['citas_no_show'] }} no-show de {{ $metricas['citas_totales'] }} citas
            </p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ingresos recuperados</p>
            <p class="mt-2 text-3xl font-semibold text-slate-900">${{ number_format($metricas['ingresos_recuperados'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">Ofertas de lista de espera aceptadas</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Puestos activos</p>
            <p class="mt-2 text-3xl font-semibold text-slate-900">{{ $metricas['puestos_activos'] }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ number_format($metricas['horas_disponibles'], 2) }} h de apertura en el rango</p>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-500">Ocupación efectiva</h2>
            <div class="h-4 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-pink-500" style="width: {{ $porcentajeOcupacion }}%"></div>
            </div>
            <p class="mt-2 text-right text-xs font-medium text-slate-600">{{ number_format($metricas['ocupacion_efectiva'], 2) }}%</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-500">Tasa de inasistencia</h2>
            <div class="h-4 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-amber-500" style="width: {{ $porcentajeNoShow }}%"></div>
            </div>
            <p class="mt-2 text-right text-xs font-medium text-slate-600">{{ number_format($metricas['no_show_rate'], 2) }}%</p>
        </div>
    </div>

    <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-4 py-3 font-semibold">Métrica</th>
                    <th class="px-4 py-3 font-semibold">Valor</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <tr>
                    <td class="px-4 py-3 text-slate-600">Horas agendadas</td>
                    <td class="px-4 py-3 font-medium text-slate-900">{{ number_format($metricas['horas_agendadas'], 2) }} h</td>
                </tr>
                <tr>
                    <td class="px-4 py-3 text-slate-600">Capacidad del rango (horas disponibles × puestos)</td>
                    <td class="px-4 py-3 font-medium text-slate-900">{{ number_format($metricas['capacidad_horas'], 2) }} h</td>
                </tr>
                <tr>
                    <td class="px-4 py-3 text-slate-600">Citas totales</td>
                    <td class="px-4 py-3 font-medium text-slate-900">{{ $metricas['citas_totales'] }}</td>
                </tr>
                <tr>
                    <td class="px-4 py-3 text-slate-600">Citas no-show</td>
                    <td class="px-4 py-3 font-medium text-slate-900">{{ $metricas['citas_no_show'] }}</td>
                </tr>
                <tr>
                    <td class="px-4 py-3 text-slate-600">Ingresos recuperados por lista de espera</td>
                    <td class="px-4 py-3 font-medium text-slate-900">${{ number_format($metricas['ingresos_recuperados'], 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    </div>
@endsection
