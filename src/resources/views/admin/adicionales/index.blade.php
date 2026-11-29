@extends('layouts.app')

@section('title', 'Adicionales')

@section('nav')
    <a href="{{ route('admin.servicios.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Catálogo</a>
    <a href="{{ route('admin.adicionales.index') }}" class="rounded-md bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-900">Adicionales</a>
    <a href="{{ route('admin.puestos.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Puestos</a>
@endsection

@section('content')
    @php
        $tipos = ['DISENO' => 'Diseño', 'RETIRO' => 'Retiro', 'OTRO' => 'Otro'];
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Adicionales</h1>
        <p class="text-sm text-slate-500">Niveles de diseño y retiros con su precio por servicio (RF-02).</p>
    </div>

    <x-admin-tabs activa="adicionales" />

    @if ($errors->any())
        <div class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Alta de adicional --}}
    <details class="mb-6 rounded-xl border border-slate-200 bg-white shadow-sm" @if ($errors->any()) open @endif>
        <summary class="cursor-pointer select-none px-5 py-4 font-semibold text-slate-900">Registrar nuevo adicional</summary>

        <form method="POST" action="{{ route('admin.adicionales.store') }}"
              class="grid gap-4 border-t border-slate-100 px-5 py-5 sm:grid-cols-2">
            @csrf

            <div>
                <label for="nombre" class="mb-1 block text-sm font-medium text-slate-700">Nombre</label>
                <input id="nombre" name="nombre" type="text" value="{{ old('nombre') }}" required
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                @error('nombre')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="tipo" class="mb-1 block text-sm font-medium text-slate-700">Tipo</label>
                <select id="tipo" name="tipo" required
                        class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                    <option value="" disabled @selected(old('tipo') === null)>Selecciona…</option>
                    @foreach ($tipos as $valor => $etiqueta)
                        <option value="{{ $valor }}" @selected(old('tipo') === $valor)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
                @error('tipo')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-end">
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="hidden" name="activo" value="0">
                    <input type="checkbox" name="activo" value="1" @checked(old('activo', true))
                           class="h-4 w-4 rounded border-slate-300 text-pink-600 focus:ring-pink-500">
                    Adicional activo
                </label>
            </div>

            <div class="flex justify-end sm:col-span-2">
                <button type="submit"
                        class="rounded-md bg-pink-600 px-3 py-2 text-sm font-semibold text-white hover:bg-pink-700">
                    Guardar adicional
                </button>
            </div>
        </form>
    </details>

    {{-- Listado de adicionales --}}
    <div class="space-y-6">
        @forelse ($adicionales as $adicional)
            @php
                $preciosPorServicio = $adicional->precios->pluck('precio_clp', 'servicio_id');
            @endphp

            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                {{-- Encabezado del adicional --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="font-semibold text-slate-900">{{ $adicional->nombre }}</h2>
                        <p class="text-xs text-slate-500">{{ $tipos[$adicional->tipo] ?? $adicional->tipo }}</p>
                    </div>

                    <div class="flex items-center gap-3">
                        @if ($adicional->activo)
                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-700">Activo</span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-medium text-slate-600">Inactivo</span>
                        @endif

                        <form method="POST"
                              action="{{ route($adicional->activo ? 'admin.adicionales.deshabilitar' : 'admin.adicionales.habilitar', $adicional) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50">
                                {{ $adicional->activo ? 'Deshabilitar' : 'Habilitar' }}
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Edición de nombre/tipo --}}
                <details class="border-b border-slate-100 px-5 py-3">
                    <summary class="cursor-pointer select-none text-sm font-medium text-pink-700">Editar adicional</summary>

                    <form method="POST" action="{{ route('admin.adicionales.update', $adicional) }}"
                          class="mt-3 grid gap-4 rounded-lg border border-slate-200 bg-slate-50 px-4 py-4 sm:grid-cols-3">
                        @csrf
                        @method('PUT')

                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Nombre</label>
                            <input name="nombre" type="text" value="{{ $adicional->nombre }}" required
                                   class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Tipo</label>
                            <select name="tipo" required
                                    class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                @foreach ($tipos as $valor => $etiqueta)
                                    <option value="{{ $valor }}" @selected($adicional->tipo === $valor)>{{ $etiqueta }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex items-end">
                            <label class="flex items-center gap-2 text-sm text-slate-600">
                                <input type="hidden" name="activo" value="0">
                                <input type="checkbox" name="activo" value="1" @checked($adicional->activo)
                                       class="h-4 w-4 rounded border-slate-300 text-pink-600 focus:ring-pink-500">
                                Activo
                            </label>
                        </div>

                        <div class="flex justify-end sm:col-span-3">
                            <button type="submit"
                                    class="rounded-md bg-pink-600 px-3 py-2 text-sm font-semibold text-white hover:bg-pink-700">
                                Actualizar adicional
                            </button>
                        </div>
                    </form>
                </details>

                {{-- Precios por servicio (pivot) --}}
                <form method="POST" action="{{ route('admin.adicionales.precios', $adicional) }}" class="px-5 py-4">
                    @csrf
                    @method('PUT')

                    <h3 class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Precio por servicio</h3>

                    @if ($servicios->isEmpty())
                        <p class="text-sm text-slate-500">No hay servicios activos para configurar precios.</p>
                    @else
                        <div class="overflow-x-auto rounded-lg border border-slate-200">
                            <table class="min-w-full divide-y divide-slate-100 text-sm">
                                <thead>
                                    <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                                        <th class="px-4 py-2 font-semibold">Servicio</th>
                                        <th class="px-4 py-2 font-semibold">Precio adicional (CLP)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($servicios as $servicio)
                                        @php
                                            $precioActual = (int) ($preciosPorServicio[$servicio->id] ?? 0);
                                        @endphp
                                        <tr>
                                            <td class="px-4 py-2 text-slate-700">{{ $servicio->nombre }}</td>
                                            <td class="px-4 py-2">
                                                <input type="number" min="0" step="1"
                                                       name="precios[{{ $servicio->id }}]"
                                                       value="{{ old('precios.'.$servicio->id, $precioActual) }}"
                                                       class="block w-40 rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                                @error('precios.'.$servicio->id)
                                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                                @enderror
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3 flex justify-end">
                            <button type="submit"
                                    class="rounded-md bg-pink-600 px-3 py-2 text-sm font-semibold text-white hover:bg-pink-700">
                                Guardar precios
                            </button>
                        </div>
                    @endif
                </form>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 bg-white/60 px-5 py-8 text-center text-slate-500">
                Aún no hay adicionales registrados.
            </div>
        @endforelse
    </div>
@endsection
