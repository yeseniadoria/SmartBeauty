@extends('layouts.app')

@section('title', 'Puestos')

@section('nav')
    <a href="{{ route('admin.servicios.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Catálogo</a>
    <a href="{{ route('admin.adicionales.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Adicionales</a>
    <a href="{{ route('admin.puestos.index') }}" class="rounded-md bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-900">Puestos</a>
@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Puestos y capacidad</h1>
        <p class="text-sm text-slate-500">Estaciones físicas y parámetros operativos del local (RF-02).</p>
    </div>

    <x-admin-tabs activa="puestos" />

    @if ($errors->any())
        <div class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Alta de puesto --}}
    <details class="mb-6 rounded-xl border border-slate-200 bg-white shadow-sm" @if ($errors->any()) open @endif>
        <summary class="cursor-pointer select-none px-5 py-4 font-semibold text-slate-900">Registrar nuevo puesto</summary>

        <form method="POST" action="{{ route('admin.puestos.store') }}"
              class="grid gap-4 border-t border-slate-100 px-5 py-5 sm:grid-cols-2">
            @csrf

            <div>
                <label for="codigo" class="mb-1 block text-sm font-medium text-slate-700">Código</label>
                <input id="codigo" name="codigo" type="text" value="{{ old('codigo') }}" required
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                @error('codigo')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="nombre" class="mb-1 block text-sm font-medium text-slate-700">Nombre</label>
                <input id="nombre" name="nombre" type="text" value="{{ old('nombre') }}" required
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                @error('nombre')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-end">
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="hidden" name="activo" value="0">
                    <input type="checkbox" name="activo" value="1" @checked(old('activo', true))
                           class="h-4 w-4 rounded border-slate-300 text-pink-600 focus:ring-pink-500">
                    Puesto activo
                </label>
            </div>

            <div class="flex justify-end sm:col-span-2">
                <button type="submit"
                        class="rounded-md bg-pink-600 px-3 py-2 text-sm font-semibold text-white hover:bg-pink-700">
                    Guardar puesto
                </button>
            </div>
        </form>
    </details>

    {{-- Tabla de puestos --}}
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-4 py-3 font-semibold">Código</th>
                    <th class="px-4 py-3 font-semibold">Nombre</th>
                    <th class="px-4 py-3 font-semibold">Estado</th>
                    <th class="px-4 py-3 text-right font-semibold">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($puestos as $puesto)
                    <tr class="{{ $puesto->activo ? '' : 'bg-slate-50 text-slate-400' }}">
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $puesto->codigo }}</td>
                        <td class="px-4 py-3">{{ $puesto->nombre }}</td>
                        <td class="px-4 py-3">
                            @if ($puesto->activo)
                                <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-700">Activo</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-medium text-slate-600">Inactivo</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <form method="POST"
                                      action="{{ route($puesto->activo ? 'admin.puestos.deshabilitar' : 'admin.puestos.habilitar', $puesto) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50">
                                        {{ $puesto->activo ? 'Deshabilitar' : 'Habilitar' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <tr class="bg-slate-50">
                        <td colspan="4" class="px-4 pb-4 pt-0">
                            <details>
                                <summary class="cursor-pointer select-none py-2 text-sm font-medium text-pink-700">Editar puesto</summary>

                                <form method="POST" action="{{ route('admin.puestos.update', $puesto) }}"
                                      class="grid gap-4 rounded-lg border border-slate-200 bg-white px-4 py-4 sm:grid-cols-3">
                                    @csrf
                                    @method('PUT')

                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-slate-700">Código</label>
                                        <input name="codigo" type="text" value="{{ $puesto->codigo }}" required
                                               class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-slate-700">Nombre</label>
                                        <input name="nombre" type="text" value="{{ $puesto->nombre }}" required
                                               class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                    </div>

                                    <div class="flex items-end">
                                        <label class="flex items-center gap-2 text-sm text-slate-600">
                                            <input type="hidden" name="activo" value="0">
                                            <input type="checkbox" name="activo" value="1" @checked($puesto->activo)
                                                   class="h-4 w-4 rounded border-slate-300 text-pink-600 focus:ring-pink-500">
                                            Activo
                                        </label>
                                    </div>

                                    <div class="flex justify-end sm:col-span-3">
                                        <button type="submit"
                                                class="rounded-md bg-pink-600 px-3 py-2 text-sm font-semibold text-white hover:bg-pink-700">
                                            Actualizar puesto
                                        </button>
                                    </div>
                                </form>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-slate-500">Aún no hay puestos registrados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
