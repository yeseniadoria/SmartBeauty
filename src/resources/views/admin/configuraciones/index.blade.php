@extends('layouts.app')

@section('title', 'Configuración del sistema')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Configuración del sistema</h1>
        <p class="text-sm text-slate-500">Parámetros operativos que afectan el motor de agenda, la lista de espera y las alertas.</p>
    </div>

    <form method="POST" action="{{ route('admin.configuraciones.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">Identidad del negocio</h2>
            <p class="mb-5 text-sm text-slate-500">Nombre y logo que se muestran en la cabecera, las pantallas de acceso y los correos.</p>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="BUSINESS_NAME" class="mb-1 block text-sm font-medium text-slate-700">
                        Nombre del negocio
                    </label>
                    <input id="BUSINESS_NAME" name="BUSINESS_NAME" type="text" required
                           value="{{ old('BUSINESS_NAME', $nombreNegocio) }}"
                           class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                    <p class="mt-1 text-xs text-slate-500">Se usa en la cabecera, el acceso y el asunto de los correos.</p>
                    @error('BUSINESS_NAME')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="BUSINESS_LOGO" class="mb-1 block text-sm font-medium text-slate-700">
                        Logo
                    </label>
                    <div class="flex items-center gap-3">
                        <span class="shrink-0">
                            <x-brand-logo variante="pequeno" />
                        </span>
                        <input id="BUSINESS_LOGO" name="BUSINESS_LOGO" type="file"
                               accept="image/png,image/jpeg,image/webp"
                               class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-pink-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-pink-700 hover:file:bg-pink-100">
                    </div>
                    <p class="mt-1 text-xs text-slate-500">PNG, JPG o WEBP de hasta 2 MB. Si no cargas un logo, se muestra la inicial del nombre.</p>
                    @error('BUSINESS_LOGO')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">Parámetros operativos</h2>
            <p class="mb-5 text-sm text-slate-500">Afectan el motor de agenda, la lista de espera y las alertas.</p>

            <div class="grid gap-5 sm:grid-cols-2">
                @foreach ($parametros as $parametro)
                    <div>
                        <label for="{{ $parametro['clave'] }}" class="mb-1 block text-sm font-medium text-slate-700">
                            {{ $parametro['etiqueta'] }}
                        </label>

                        @if ($parametro['tipo'] === 'boolean')
                            <select id="{{ $parametro['clave'] }}" name="{{ $parametro['clave'] }}"
                                    class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                <option value="true" @selected($parametro['valor'] === 'true')>Activado</option>
                                <option value="false" @selected($parametro['valor'] === 'false')>Desactivado</option>
                            </select>
                        @else
                            <div class="flex items-center gap-2">
                                <input id="{{ $parametro['clave'] }}" name="{{ $parametro['clave'] }}"
                                       type="number" step="1" min="0"
                                       value="{{ old($parametro['clave'], $parametro['valor']) }}"
                                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                                @if ($parametro['unidad'])
                                    <span class="whitespace-nowrap text-sm text-slate-500">{{ $parametro['unidad'] }}</span>
                                @endif
                            </div>
                        @endif

                        <p class="mt-1 text-xs text-slate-500">{{ $parametro['ayuda'] }}</p>
                        @error($parametro['clave'])
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button type="submit"
                    class="rounded-md bg-pink-600 px-4 py-2 text-sm font-semibold text-white hover:bg-pink-700">
                Guardar cambios
            </button>
            <a href="{{ route('panel') }}"
               class="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Cancelar
            </a>
        </div>
    </form>
@endsection
