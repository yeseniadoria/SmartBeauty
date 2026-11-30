@extends('layouts.app')

@section('title', 'Mi perfil')

@section('nav')
    <a href="{{ route('agenda.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Mi agenda</a>
    <a href="{{ route('perfil.edit') }}" class="rounded-md bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-900">Mi perfil</a>
@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Mi perfil</h1>
        <p class="text-sm text-slate-500">Actualiza tu especialidad y el color con el que aparecerás en la agenda de reservas.</p>
    </div>

    <div class="max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <dl class="mb-6 space-y-3 text-sm">
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Nombre</dt>
                <dd class="font-medium text-slate-900">{{ $usuario->nombre }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Correo electrónico</dt>
                <dd class="font-medium text-slate-900">{{ $usuario->email }}</dd>
            </div>
        </dl>

        <form method="POST" action="{{ route('perfil.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="especialidad" class="mb-1 block text-sm font-medium text-slate-700">Especialidad</label>
                <input id="especialidad" name="especialidad" type="text"
                       value="{{ old('especialidad', $profesional->especialidad) }}"
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                @error('especialidad')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Color de agenda</label>
                <x-color-picker name="color_agenda" :value="$profesional->color_agenda ?? '#EC4899'" />
                @error('color_agenda')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <button type="submit"
                    class="rounded-md bg-pink-600 px-3 py-2 text-sm font-semibold text-white hover:bg-pink-700">
                Guardar
            </button>
        </form>
    </div>
@endsection
