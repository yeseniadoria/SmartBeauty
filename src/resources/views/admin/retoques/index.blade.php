@extends('layouts.app')

@section('title', 'Ciclos de retoque')

@section('nav')
    <a href="{{ route('admin.servicios.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Catálogo</a>
    <a href="{{ route('admin.adicionales.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Adicionales</a>
    <a href="{{ route('admin.puestos.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Puestos</a>
    <a href="{{ route('admin.retoques.index') }}" class="rounded-md bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-900">Retoques</a>
@endsection

@section('content')
    @php
        $etiquetas = [
            'PENDIENTE_RECORDATORIO' => ['Pendiente', 'bg-amber-100 text-amber-700'],
            'RECORDADO' => ['Recordado', 'bg-emerald-100 text-emerald-700'],
            'ATENDIDO' => ['Atendido', 'bg-sky-100 text-sky-700'],
            'DESCARTADO' => ['Descartado', 'bg-slate-200 text-slate-600'],
        ];
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Ciclos de retoque</h1>
        <p class="text-sm text-slate-500">
            Fechas estimadas de retorno proyectadas a partir de la vida útil del material.
        </p>
    </div>

    <x-admin-tabs activa="retoques" />

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.retoques.index') }}"
           class="rounded-md border px-3 py-1.5 text-xs font-semibold {{ $estado === null ? 'border-pink-300 bg-pink-50 text-pink-700' : 'border-slate-300 text-slate-600 hover:bg-slate-50' }}">
            Todos
        </a>
        @foreach ($estados as $clave)
            <a href="{{ route('admin.retoques.index', ['estado' => $clave]) }}"
               class="rounded-md border px-3 py-1.5 text-xs font-semibold {{ $estado === $clave ? 'border-pink-300 bg-pink-50 text-pink-700' : 'border-slate-300 text-slate-600 hover:bg-slate-50' }}">
                {{ $etiquetas[$clave][0] }}
            </a>
        @endforeach
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-4 py-3 font-semibold">Clienta</th>
                    <th class="px-4 py-3 font-semibold">Servicio</th>
                    <th class="px-4 py-3 font-semibold">Fecha estimada</th>
                    <th class="px-4 py-3 font-semibold">Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($ciclos as $ciclo)
                    @php $etiqueta = $etiquetas[$ciclo->estado] ?? [$ciclo->estado, 'bg-slate-200 text-slate-700']; @endphp
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">
                            {{ $ciclo->cliente?->usuario?->nombre ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $ciclo->servicio?->nombre ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $ciclo->fecha_estimada->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $etiqueta[1] }}">
                                {{ $etiqueta[0] }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-10 text-center text-slate-500">
                            No hay ciclos de retoque para mostrar.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
