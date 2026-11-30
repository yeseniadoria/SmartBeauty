@extends('layouts.app')

@section('title', 'Configuración del sistema')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Configuración del sistema</h1>
        <p class="text-sm text-slate-500">Parámetros operativos que afectan el motor de agenda, la lista de espera y las alertas.</p>
    </div>

    <form method="POST" action="{{ route('admin.configuraciones.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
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
