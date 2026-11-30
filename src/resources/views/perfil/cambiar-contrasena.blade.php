@extends('layouts.app')

@section('title', 'Cambiar contraseña')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Cambiar contraseña</h1>
        <p class="text-sm text-slate-500">Actualiza tu contraseña de acceso al sistema.</p>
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

        <form method="POST" action="{{ route('perfil.contrasena.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="contrasena_actual" class="mb-1 block text-sm font-medium text-slate-700">Contraseña actual</label>
                <input id="contrasena_actual" name="contrasena_actual" type="password" required autocomplete="current-password"
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                @error('contrasena_actual')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="contrasena" class="mb-1 block text-sm font-medium text-slate-700">Nueva contraseña</label>
                <input id="contrasena" name="contrasena" type="password" required autocomplete="new-password"
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                <p class="mt-1 text-xs text-slate-500">Mínimo 8 caracteres.</p>
                @error('contrasena')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="contrasena_confirmation" class="mb-1 block text-sm font-medium text-slate-700">Confirmar nueva contraseña</label>
                <input id="contrasena_confirmation" name="contrasena_confirmation" type="password" required autocomplete="new-password"
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                @error('contrasena_confirmation')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <button type="submit"
                    class="rounded-md bg-pink-600 px-3 py-2 text-sm font-semibold text-white hover:bg-pink-700">
                Actualizar contraseña
            </button>
        </form>
    </div>
@endsection
