@extends('layouts.app')

@section('title', 'Clientas')


@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Clientas</h1>
        <p class="text-sm text-slate-500">
            Fichas de clientas registradas, con acceso a su historial de citas, retoques e incidentes.
        </p>
    </div>

    <form method="GET" action="{{ route('admin.clientes.index') }}"
          class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <label class="flex flex-1 flex-col gap-1 text-xs font-semibold uppercase tracking-wide text-slate-500">
            Buscar por nombre o correo
            <input type="text" name="buscar" value="{{ $buscar }}" placeholder="Ej: Camila o cliente@demo.cl"
                   class="rounded-md border border-slate-300 px-3 py-2 text-sm font-normal normal-case text-slate-700">
        </label>
        <button type="submit" class="rounded-md bg-pink-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-pink-700">
            Buscar
        </button>
        <a href="{{ route('admin.clientes.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
            Limpiar
        </a>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-4 py-3 font-semibold">Nombre</th>
                    <th class="px-4 py-3 font-semibold">Correo</th>
                    <th class="px-4 py-3 font-semibold">Teléfono</th>
                    <th class="px-4 py-3 font-semibold">Citas</th>
                    <th class="px-4 py-3 font-semibold">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($clientes as $cliente)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">
                            {{ $cliente->usuario?->nombre ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $cliente->usuario?->email ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $cliente->telefono_enmascarado ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $cliente->citas_count }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.clientes.show', $cliente) }}"
                               class="rounded-md border border-slate-300 px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                Ver ficha
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                            No se encontraron clientas con esos criterios.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
