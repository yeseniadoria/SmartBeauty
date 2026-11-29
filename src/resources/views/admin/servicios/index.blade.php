@extends('layouts.app')

@section('title', 'Catálogo de servicios')

@section('nav')
    <a href="{{ route('admin.servicios.index') }}" class="rounded-md bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-900">Catálogo</a>
    <a href="{{ route('admin.adicionales.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Adicionales</a>
    <a href="{{ route('admin.puestos.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Puestos</a>
@endsection

@section('content')
    @php
        $tipos = ['ESMALTADO' => 'Esmaltado', 'ACRILICO' => 'Acrílico', 'OTRO' => 'Otro'];
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Catálogo de servicios</h1>
        <p class="text-sm text-slate-500">Administra servicios, precios, duraciones y parámetros operativos (RF-02).</p>
    </div>

    <x-admin-tabs activa="servicios" />

    @if ($errors->any())
        <div class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Alta de servicio --}}
    <details class="mb-6 rounded-xl border border-slate-200 bg-white shadow-sm" @if ($errors->any()) open @endif>
        <summary class="cursor-pointer select-none px-5 py-4 font-semibold text-slate-900">Registrar nuevo servicio</summary>

        <form method="POST" action="{{ route('admin.servicios.store') }}"
              class="grid gap-4 border-t border-slate-100 px-5 py-5 sm:grid-cols-2">
            @csrf

            <div>
                <label for="nombre" class="mb-1 block text-sm font-medium text-slate-700">Nombre</label>
                <input id="nombre" name="nombre" type="text" value="{{ old('nombre') }}" required
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                @error('nombre')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="tipo_tecnica" class="mb-1 block text-sm font-medium text-slate-700">Tipo de técnica</label>
                <select id="tipo_tecnica" name="tipo_tecnica" required
                        class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                    <option value="" disabled @selected(old('tipo_tecnica') === null)>Selecciona…</option>
                    @foreach ($tipos as $valor => $etiqueta)
                        <option value="{{ $valor }}" @selected(old('tipo_tecnica') === $valor)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
                @error('tipo_tecnica')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="precio_clp" class="mb-1 block text-sm font-medium text-slate-700">Precio (CLP)</label>
                <input id="precio_clp" name="precio_clp" type="number" min="0" step="1" value="{{ old('precio_clp') }}" required
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                @error('precio_clp')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="duracion_min" class="mb-1 block text-sm font-medium text-slate-700">Duración (min, múltiplo de 15)</label>
                <input id="duracion_min" name="duracion_min" type="number" min="15" step="15" value="{{ old('duracion_min') }}" required
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                @error('duracion_min')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="ciclo_retoque_dias" class="mb-1 block text-sm font-medium text-slate-700">Ciclo de retoque (días)</label>
                <input id="ciclo_retoque_dias" name="ciclo_retoque_dias" type="number" min="0" step="1" value="{{ old('ciclo_retoque_dias') }}"
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                @error('ciclo_retoque_dias')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-2">
                <label for="descripcion" class="mb-1 block text-sm font-medium text-slate-700">Descripción</label>
                <input id="descripcion" name="descripcion" type="text" value="{{ old('descripcion') }}"
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                @error('descripcion')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-end">
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="hidden" name="activo" value="0">
                    <input type="checkbox" name="activo" value="1" @checked(old('activo', true))
                           class="h-4 w-4 rounded border-slate-300 text-pink-600 focus:ring-pink-500">
                    Servicio activo
                </label>
            </div>

            <div class="flex justify-end sm:col-span-2">
                <button type="submit"
                        class="rounded-md bg-pink-600 px-3 py-2 text-sm font-semibold text-white hover:bg-pink-700">
                    Guardar servicio
                </button>
            </div>
        </form>
    </details>

    {{-- Tabla de servicios --}}
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-4 py-3 font-semibold">Nombre</th>
                    <th class="px-4 py-3 font-semibold">Tipo</th>
                    <th class="px-4 py-3 font-semibold">Duración</th>
                    <th class="px-4 py-3 font-semibold">Precio CLP</th>
                    <th class="px-4 py-3 font-semibold">Ciclo retoque</th>
                    <th class="px-4 py-3 font-semibold">Activo</th>
                    <th class="px-4 py-3 text-right font-semibold">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($servicios as $servicio)
                    <tr class="{{ $servicio->activo ? '' : 'bg-slate-50 text-slate-400' }}">
                        <td class="px-4 py-3">
                            <span class="font-medium text-slate-900">{{ $servicio->nombre }}</span>
                            @if ($servicio->descripcion)
                                <span class="mt-0.5 block text-xs text-slate-500">{{ $servicio->descripcion }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $tipos[$servicio->tipo_tecnica] ?? $servicio->tipo_tecnica }}</td>
                        <td class="px-4 py-3">{{ $servicio->duracion_min }} min</td>
                        <td class="px-4 py-3">${{ number_format($servicio->precio_clp, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">
                            {{ $servicio->ciclo_retoque_dias ? $servicio->ciclo_retoque_dias.' días' : '—' }}
                        </td>
                        <td class="px-4 py-3">
                            @if ($servicio->activo)
                                <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-700">Activo</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-medium text-slate-600">Inactivo</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <form method="POST"
                                      action="{{ route($servicio->activo ? 'admin.servicios.deshabilitar' : 'admin.servicios.habilitar', $servicio) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50">
                                        {{ $servicio->activo ? 'Deshabilitar' : 'Habilitar' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <tr class="bg-slate-50">
                        <td colspan="7" class="px-4 pb-4 pt-0">
                            <details>
                                <summary class="cursor-pointer select-none py-2 text-sm font-medium text-pink-700">Editar servicio</summary>

                                <form method="POST" action="{{ route('admin.servicios.update', $servicio) }}"
                                      class="grid gap-4 rounded-lg border border-slate-200 bg-white px-4 py-4 sm:grid-cols-2">
                                    @csrf
                                    @method('PUT')

                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-slate-700">Nombre</label>
                                        <input name="nombre" type="text" value="{{ $servicio->nombre }}" required
                                               class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-slate-700">Tipo de técnica</label>
                                        <select name="tipo_tecnica" required
                                                class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                            @foreach ($tipos as $valor => $etiqueta)
                                                <option value="{{ $valor }}" @selected($servicio->tipo_tecnica === $valor)>{{ $etiqueta }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-slate-700">Precio (CLP)</label>
                                        <input name="precio_clp" type="number" min="0" step="1" value="{{ $servicio->precio_clp }}" required
                                               class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-slate-700">Duración (min, múltiplo de 15)</label>
                                        <input name="duracion_min" type="number" min="15" step="15" value="{{ $servicio->duracion_min }}" required
                                               class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-slate-700">Ciclo de retoque (días)</label>
                                        <input name="ciclo_retoque_dias" type="number" min="0" step="1" value="{{ $servicio->ciclo_retoque_dias }}"
                                               class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                    </div>

                                    <div class="flex items-end">
                                        <label class="flex items-center gap-2 text-sm text-slate-600">
                                            <input type="hidden" name="activo" value="0">
                                            <input type="checkbox" name="activo" value="1" @checked($servicio->activo)
                                                   class="h-4 w-4 rounded border-slate-300 text-pink-600 focus:ring-pink-500">
                                            Servicio activo
                                        </label>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="mb-1 block text-sm font-medium text-slate-700">Descripción</label>
                                        <input name="descripcion" type="text" value="{{ $servicio->descripcion }}"
                                               class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                    </div>

                                    <div class="flex justify-end sm:col-span-2">
                                        <button type="submit"
                                                class="rounded-md bg-pink-600 px-3 py-2 text-sm font-semibold text-white hover:bg-pink-700">
                                            Actualizar servicio
                                        </button>
                                    </div>
                                </form>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">Aún no hay servicios registrados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Adicionales activos (referencia) --}}
    @if ($adicionales->isNotEmpty())
        <div class="mt-8">
            <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">Adicionales activos</h2>
            <div class="flex flex-wrap gap-2">
                @foreach ($adicionales as $adicional)
                    <span class="inline-flex items-center rounded-full border border-slate-200 bg-white px-3 py-1 text-xs text-slate-600">
                        {{ $adicional->nombre }} · {{ $adicional->tipo }}
                    </span>
                @endforeach
            </div>
        </div>
    @endif
@endsection
