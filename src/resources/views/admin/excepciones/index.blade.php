@extends('layouts.app')

@section('title', 'Excepciones de calendario')

@section('nav')
    <a href="{{ route('admin.servicios.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Catálogo</a>
    <a href="{{ route('admin.puestos.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Puestos</a>
    <a href="{{ route('admin.horarios.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Horarios</a>
    <a href="{{ route('admin.excepciones.index') }}" class="rounded-md bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-900">Calendario</a>
@endsection

@section('content')
    @php
        $tipos = [
            'CIERRE' => ['label' => 'Cierre', 'clase' => 'bg-red-100 text-red-700'],
            'APERTURA_EXTRA' => ['label' => 'Apertura extra', 'clase' => 'bg-emerald-100 text-emerald-700'],
            'HORARIO_ESPECIAL' => ['label' => 'Horario especial', 'clase' => 'bg-amber-100 text-amber-700'],
        ];
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Excepciones de calendario</h1>
        <p class="text-sm text-slate-500">Cierres, feriados y aperturas extraordinarias que modifican la disponibilidad (RN-22).</p>
    </div>

    <x-admin-tabs activa="excepciones" />

    <details class="mb-6 rounded-xl border border-slate-200 bg-white shadow-sm" @if ($errors->any()) open @endif>
        <summary class="cursor-pointer select-none px-5 py-4 font-semibold text-slate-900">Registrar excepción de calendario</summary>

        <form method="POST" action="{{ route('admin.excepciones.store') }}"
              class="grid gap-4 border-t border-slate-100 px-5 py-5 sm:grid-cols-2 lg:grid-cols-3">
            @csrf

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Tipo</label>
                <select name="tipo" required class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($tipos as $clave => $tipo)
                        <option value="{{ $clave }}" @selected(old('tipo') === $clave)>{{ $tipo['label'] }}</option>
                    @endforeach
                </select>
                @error('tipo')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Aplica a</label>
                <select name="profesional_id" class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Todo el local (global)</option>
                    @foreach ($profesionales as $profesional)
                        <option value="{{ $profesional->id }}" @selected(old('profesional_id') == $profesional->id)>
                            {{ $profesional->usuario?->nombre ?? 'Especialista' }}
                        </option>
                    @endforeach
                </select>
                @error('profesional_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Motivo</label>
                <input type="text" name="motivo" value="{{ old('motivo') }}" maxlength="255"
                       placeholder="Feriado legal, vacaciones, mantención…"
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                @error('motivo')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Fecha desde</label>
                <input type="date" name="fecha_desde" value="{{ old('fecha_desde') }}" required
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                @error('fecha_desde')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Fecha hasta</label>
                <input type="date" name="fecha_hasta" value="{{ old('fecha_hasta') }}" required
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                @error('fecha_hasta')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Hora inicio <span class="text-slate-400">(opc.)</span></label>
                    <input type="time" name="hora_inicio" value="{{ old('hora_inicio') }}"
                           class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Hora término <span class="text-slate-400">(opc.)</span></label>
                    <input type="time" name="hora_fin" value="{{ old('hora_fin') }}"
                           class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <p class="text-xs text-slate-500 sm:col-span-2 lg:col-span-3">
                <strong>CIERRE</strong> sin horario cierra todo el día; con horario cierra solo ese tramo.
                <strong>APERTURA_EXTRA</strong> y <strong>HORARIO_ESPECIAL</strong> requieren horario.
            </p>

            <div class="sm:col-span-2 lg:col-span-3 flex justify-end">
                <button type="submit" class="rounded-md bg-pink-600 px-3 py-2 text-sm font-semibold text-white hover:bg-pink-700">
                    Guardar excepción
                </button>
            </div>
        </form>
    </details>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-4 py-3 font-semibold">Tipo</th>
                    <th class="px-4 py-3 font-semibold">Rango</th>
                    <th class="px-4 py-3 font-semibold">Aplica a</th>
                    <th class="px-4 py-3 font-semibold">Motivo</th>
                    <th class="px-4 py-3 font-semibold">Estado</th>
                    <th class="px-4 py-3 text-right font-semibold">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($excepciones as $excepcion)
                    <tr class="{{ $excepcion->activo ? '' : 'bg-slate-50 text-slate-400' }}">
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $tipos[$excepcion->tipo]['clase'] ?? 'bg-slate-100 text-slate-700' }}">
                                {{ $tipos[$excepcion->tipo]['label'] ?? $excepcion->tipo }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            {{ $excepcion->fecha_desde->format('d/m/Y') }} – {{ $excepcion->fecha_hasta->format('d/m/Y') }}
                            @if ($excepcion->hora_inicio && $excepcion->hora_fin)
                                <span class="block text-xs text-slate-500">
                                    {{ substr($excepcion->hora_inicio, 0, 5) }} – {{ substr($excepcion->hora_fin, 0, 5) }}
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            {{ $excepcion->profesional?->usuario?->nombre ?? 'Todo el local' }}
                        </td>
                        <td class="px-4 py-3">{{ $excepcion->motivo ?? '—' }}</td>
                        <td class="px-4 py-3">
                            @if ($excepcion->activo)
                                <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-700">Activa</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-medium text-slate-600">Inactiva</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <form method="POST"
                                      action="{{ route($excepcion->activo ? 'admin.excepciones.deshabilitar' : 'admin.excepciones.habilitar', $excepcion) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit"
                                            class="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50">
                                        {{ $excepcion->activo ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">No hay excepciones de calendario registradas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
