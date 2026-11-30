@extends('layouts.app')

@section('title', 'Usuarios')

@section('nav')
    <a href="{{ route('admin.servicios.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Catálogo</a>
    <a href="{{ route('admin.adicionales.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Adicionales</a>
    <a href="{{ route('admin.puestos.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Puestos</a>
    <a href="{{ route('admin.usuarios.index') }}" class="rounded-md bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-900">Usuarios</a>
@endsection

@section('content')
    @php
        $etiquetasRol = [
            'ADMIN' => ['Administradora', 'bg-pink-100 text-pink-700'],
            'PROFESIONAL' => ['Especialista', 'bg-violet-100 text-violet-700'],
            'CLIENTE' => ['Clienta', 'bg-sky-100 text-sky-700'],
        ];
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Usuarios y especialistas</h1>
        <p class="text-sm text-slate-500">Alta y gestión de administradoras, especialistas y clientas.</p>
    </div>

    <x-admin-tabs activa="usuarios" />

    @if ($errors->any())
        <div class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Alta de usuario --}}
    <details class="mb-6 rounded-xl border border-slate-200 bg-white shadow-sm" @if ($errors->any()) open @endif>
        <summary class="cursor-pointer select-none px-5 py-4 font-semibold text-slate-900">Registrar nuevo usuario</summary>

        <form method="POST" action="{{ route('admin.usuarios.store') }}" data-usuario-form
              class="grid gap-4 border-t border-slate-100 px-5 py-5 sm:grid-cols-2">
            @csrf

            <div>
                <label for="nombre" class="mb-1 block text-sm font-medium text-slate-700">Nombre</label>
                <input id="nombre" name="nombre" type="text" value="{{ old('nombre') }}" required
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                @error('nombre')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Correo electrónico</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                @error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="rol" class="mb-1 block text-sm font-medium text-slate-700">Rol</label>
                <select id="rol" name="rol" data-rol-select required
                        class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                    <option value="CLIENTE" @selected(old('rol') === 'CLIENTE')>Clienta</option>
                    <option value="PROFESIONAL" @selected(old('rol', 'PROFESIONAL') === 'PROFESIONAL')>Especialista</option>
                    <option value="ADMIN" @selected(old('rol') === 'ADMIN')>Administradora</option>
                </select>
                @error('rol')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="telefono" class="mb-1 block text-sm font-medium text-slate-700">Teléfono <span class="text-slate-400">(opcional)</span></label>
                <input id="telefono" name="telefono" type="text" value="{{ old('telefono') }}"
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                @error('telefono')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div data-rol-profesional>
                <label for="especialidad" class="mb-1 block text-sm font-medium text-slate-700">Especialidad</label>
                <input id="especialidad" name="especialidad" type="text" value="{{ old('especialidad') }}"
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                @error('especialidad')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div data-rol-profesional>
                <label class="mb-1 block text-sm font-medium text-slate-700">Color de agenda</label>
                <x-color-picker name="color_agenda" :value="old('color_agenda', '#EC4899')" />
                @error('color_agenda')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div data-rol-profesional>
                <label for="puesto_id" class="mb-1 block text-sm font-medium text-slate-700">Puesto de trabajo</label>
                <select id="puesto_id" name="puesto_id"
                        class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                    <option value="">Automático (primer puesto libre)</option>
                    @foreach ($puestos as $puesto)
                        <option value="{{ $puesto->id }}" @selected(old('puesto_id') == $puesto->id)>
                            {{ $puesto->nombre }} ({{ $puesto->codigo }})
                        </option>
                    @endforeach
                </select>
                @error('puesto_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium text-slate-700">Contraseña</label>
                <input id="password" name="password" type="password" required autocomplete="new-password"
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                @error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-1 block text-sm font-medium text-slate-700">Confirmar contraseña</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required
                       autocomplete="new-password"
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
            </div>

            <div class="flex items-end">
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="hidden" name="activo" value="0">
                    <input type="checkbox" name="activo" value="1" @checked(old('activo', true))
                           class="h-4 w-4 rounded border-slate-300 text-pink-600 focus:ring-pink-500">
                    Usuario activo
                </label>
            </div>

            <div class="flex justify-end sm:col-span-2">
                <button type="submit"
                        class="rounded-md bg-pink-600 px-3 py-2 text-sm font-semibold text-white hover:bg-pink-700">
                    Guardar usuario
                </button>
            </div>
        </form>
    </details>

    {{-- Tabla de usuarios --}}
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-4 py-3 font-semibold">Usuario</th>
                    <th class="px-4 py-3 font-semibold">Rol</th>
                    <th class="px-4 py-3 font-semibold">Estado</th>
                    <th class="px-4 py-3 text-right font-semibold">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($usuarios as $usuario)
                    <tr class="{{ $usuario->activo ? '' : 'bg-slate-50 text-slate-400' }}">
                        <td class="px-4 py-3">
                            <span class="block font-medium text-slate-900">{{ $usuario->nombre }}</span>
                            <span class="block text-xs text-slate-500">{{ $usuario->email }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $etiquetasRol[$usuario->rol][1] ?? 'bg-slate-200 text-slate-600' }}">
                                {{ $etiquetasRol[$usuario->rol][0] ?? $usuario->rol }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @if ($usuario->activo)
                                <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-700">Activo</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-medium text-slate-600">Inactivo</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <form method="POST"
                                      action="{{ route($usuario->activo ? 'admin.usuarios.deshabilitar' : 'admin.usuarios.habilitar', $usuario) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50">
                                        {{ $usuario->activo ? 'Deshabilitar' : 'Habilitar' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <tr class="bg-slate-50">
                        <td colspan="4" class="px-4 pb-4 pt-0">
                            <details>
                                <summary class="cursor-pointer select-none py-2 text-sm font-medium text-pink-700">Editar usuario</summary>

                                <form method="POST" action="{{ route('admin.usuarios.update', $usuario) }}" data-usuario-form
                                      class="grid gap-4 rounded-lg border border-slate-200 bg-white px-4 py-4 sm:grid-cols-3">
                                    @csrf
                                    @method('PUT')

                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-slate-700">Nombre</label>
                                        <input name="nombre" type="text" value="{{ $usuario->nombre }}" required
                                               class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-slate-700">Correo electrónico</label>
                                        <input name="email" type="email" value="{{ $usuario->email }}" required
                                               class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-slate-700">Rol</label>
                                        <select name="rol" data-rol-select required
                                                class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                            <option value="CLIENTE" @selected($usuario->rol === 'CLIENTE')>Clienta</option>
                                            <option value="PROFESIONAL" @selected($usuario->rol === 'PROFESIONAL')>Especialista</option>
                                            <option value="ADMIN" @selected($usuario->rol === 'ADMIN')>Administradora</option>
                                        </select>
                                    </div>

                                    <div data-rol-profesional>
                                        <label class="mb-1 block text-sm font-medium text-slate-700">Especialidad</label>
                                        <input name="especialidad" type="text" value="{{ $usuario->profesional?->especialidad }}"
                                               class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                    </div>

                                    <div data-rol-profesional>
                                        <label class="mb-1 block text-sm font-medium text-slate-700">Color de agenda</label>
                                        <x-color-picker name="color_agenda" :value="$usuario->profesional?->color_agenda ?? '#EC4899'" />
                                    </div>

                                    <div data-rol-profesional>
                                        <label class="mb-1 block text-sm font-medium text-slate-700">Puesto de trabajo</label>
                                        <select name="puesto_id"
                                                class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                            <option value="">Automático (primer puesto libre)</option>
                                            @foreach ($puestos as $puesto)
                                                <option value="{{ $puesto->id }}" @selected($usuario->profesional?->puesto_id == $puesto->id)>
                                                    {{ $puesto->nombre }} ({{ $puesto->codigo }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div data-rol-cliente>
                                        <label class="mb-1 block text-sm font-medium text-slate-700">Teléfono <span class="text-slate-400">(opcional)</span></label>
                                        <input name="telefono" type="text" value=""
                                               class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-slate-700">Nueva contraseña <span class="text-slate-400">(opcional)</span></label>
                                        <input name="password" type="password" autocomplete="new-password"
                                               class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-slate-700">Confirmar contraseña</label>
                                        <input name="password_confirmation" type="password" autocomplete="new-password"
                                               class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                    </div>

                                    <div class="flex items-end">
                                        <label class="flex items-center gap-2 text-sm text-slate-600">
                                            <input type="hidden" name="activo" value="0">
                                            <input type="checkbox" name="activo" value="1" @checked($usuario->activo)
                                                   class="h-4 w-4 rounded border-slate-300 text-pink-600 focus:ring-pink-500">
                                            Activo
                                        </label>
                                    </div>

                                    <div class="flex justify-end sm:col-span-3">
                                        <button type="submit"
                                                class="rounded-md bg-pink-600 px-3 py-2 text-sm font-semibold text-white hover:bg-pink-700">
                                            Actualizar usuario
                                        </button>
                                    </div>
                                </form>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-slate-500">Aún no hay usuarios registrados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <script>
        (() => {
            const sincronizar = (form) => {
                const rol = form.querySelector('[data-rol-select]')?.value;

                form.querySelectorAll('[data-rol-profesional]').forEach((el) => el.classList.toggle('hidden', rol !== 'PROFESIONAL'));
                form.querySelectorAll('[data-rol-cliente]').forEach((el) => el.classList.toggle('hidden', rol !== 'CLIENTE'));
            };

            document.querySelectorAll('[data-usuario-form]').forEach((form) => {
                form.querySelector('[data-rol-select]')?.addEventListener('change', () => sincronizar(form));
                sincronizar(form);
            });
        })();
    </script>
@endsection
