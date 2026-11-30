@extends('layouts.app')

@section('title', 'Mantenimiento y estado del sistema')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Mantenimiento y estado del sistema</h1>
        <p class="text-sm text-slate-500">Salud de la cola de trabajos y datos del entorno de ejecución.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Estado de la cola --}}
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold text-slate-900">Cola de trabajos</h2>

            <dl class="space-y-3 text-sm">
                <div class="flex items-center justify-between">
                    <dt class="text-slate-500">Trabajos pendientes</dt>
                    <dd class="font-medium {{ $jobsPendientes > 0 ? 'text-amber-600' : 'text-emerald-600' }}">
                        {{ $jobsPendientes }}
                    </dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-slate-500">Trabajos fallidos</dt>
                    <dd class="font-medium {{ $jobsFallidos > 0 ? 'text-red-600' : 'text-emerald-600' }}">
                        {{ $jobsFallidos }}
                    </dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-slate-500">Estado de la cola</dt>
                    <dd class="font-medium text-slate-900">{{ $colaActiva }}</dd>
                </div>
            </dl>

            <p class="mt-4 text-xs text-slate-500">
                Los trabajos de correo se procesan en el contenedor <code>queue</code>.
                Si hay trabajos pendientes por mucho tiempo, verifica que el worker esté corriendo.
            </p>
        </section>

        {{-- Información del sistema --}}
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold text-slate-900">Información del sistema</h2>

            <dl class="space-y-3 text-sm">
                @foreach ($sistema as $etiqueta => $valor)
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">{{ $etiqueta }}</dt>
                        <dd class="truncate font-medium text-slate-900" title="{{ $valor }}">{{ $valor }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    </div>
@endsection
