@extends('layouts.app')

@section('title', 'Horarios laborales')

@section('nav')
    <a href="{{ route('admin.servicios.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Catálogo</a>
    <a href="{{ route('admin.puestos.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Puestos</a>
    <a href="{{ route('admin.horarios.index') }}" class="rounded-md bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-900">Horarios</a>
@endsection

@section('content')
    @php
        $dias = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Horarios laborales</h1>
        <p class="text-sm text-slate-500">Bloques de atención por especialista y día de la semana (RN-22).</p>
    </div>

    <x-admin-tabs activa="horarios" />

    @if ($profesionales->isEmpty())
        <div class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-sm">
            No hay especialistas activas. Registra una en <a href="{{ route('admin.usuarios.index') }}" class="font-medium text-pink-600 hover:underline">Usuarios</a>.
        </div>
    @else
        @foreach ($profesionales as $profesional)
            <section class="mb-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <header class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50 px-5 py-3">
                    <div class="flex items-center gap-3">
                        <span class="h-3 w-3 rounded-full" style="background: {{ $profesional->color_agenda ?? '#EC4899' }}"></span>
                        <h2 class="font-semibold text-slate-900">{{ $profesional->usuario?->nombre ?? 'Especialista' }}</h2>
                        <span class="text-xs text-slate-500">{{ $profesional->especialidad }}</span>
                    </div>
                    <button type="button" data-toggle-form data-target="form-horario-{{ $profesional->id }}"
                            class="rounded-md bg-pink-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-pink-700">
                        + Agregar bloque
                    </button>
                </header>

                <div class="px-5 py-4">
                    {{-- Formulario de alta (colapsable) --}}
                    <form method="POST" action="{{ route('admin.horarios.store') }}" data-form-id="form-horario-{{ $profesional->id }}"
                          class="mb-4 hidden grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:grid-cols-4">
                        @csrf
                        <input type="hidden" name="profesional_id" value="{{ $profesional->id }}">

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Día</label>
                            <select name="dia_semana" required
                                    class="block w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                                @foreach ($dias as $n => $nombre)
                                    <option value="{{ $n }}">{{ $nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Inicio</label>
                            <input type="time" name="hora_inicio" value="09:00" required
                                   class="block w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Término</label>
                            <input type="time" name="hora_fin" value="13:00" required
                                   class="block w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="w-full rounded-md bg-slate-900 px-3 py-1.5 text-sm font-semibold text-white hover:bg-slate-700">
                                Guardar
                            </button>
                        </div>
                    </form>

                    @if ($profesional->horarios->isEmpty())
                        <p class="text-sm text-slate-400">Sin bloques horarios configurados.</p>
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($profesional->horarios as $horario)
                                <li class="flex flex-wrap items-center justify-between gap-3 py-2">
                                    <form method="POST" action="{{ route('admin.horarios.update', $horario) }}"
                                          class="flex flex-wrap items-center gap-2">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="profesional_id" value="{{ $profesional->id }}">
                                        <select name="dia_semana" class="rounded-md border border-slate-300 px-2 py-1 text-sm">
                                            @foreach ($dias as $n => $nombre)
                                                <option value="{{ $n }}" @selected($horario->dia_semana === $n)>{{ $nombre }}</option>
                                            @endforeach
                                        </select>
                                        <input type="time" name="hora_inicio" value="{{ substr($horario->hora_inicio, 0, 5) }}"
                                               class="rounded-md border border-slate-300 px-2 py-1 text-sm">
                                        <span class="text-slate-400">–</span>
                                        <input type="time" name="hora_fin" value="{{ substr($horario->hora_fin, 0, 5) }}"
                                               class="rounded-md border border-slate-300 px-2 py-1 text-sm">
                                        <button type="submit" class="rounded-md border border-slate-300 px-2 py-1 text-xs text-slate-700 hover:bg-slate-50">
                                            Actualizar
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.horarios.destroy', $horario) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-md border border-red-200 px-2 py-1 text-xs text-red-600 hover:bg-red-50">
                                            Eliminar
                                        </button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>
        @endforeach
    @endif

    <script>
        document.querySelectorAll('[data-toggle-form]').forEach((boton) => {
            boton.addEventListener('click', () => {
                const form = document.querySelector('[data-form-id="' + boton.getAttribute('data-target') + '"]');
                if (form) form.classList.toggle('hidden');
            });
        });
    </script>
@endsection
