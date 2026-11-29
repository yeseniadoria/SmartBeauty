@props(['titulo', 'ruta' => null])

@php
    $disponible = $ruta && Route::has($ruta);
@endphp

@if ($disponible)
    <a href="{{ route($ruta) }}"
       class="group block rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-pink-300 hover:shadow-md">
        <h2 class="flex items-center justify-between font-semibold text-slate-900">
            {{ $titulo }}
            <span class="text-pink-600 transition group-hover:translate-x-0.5">&rarr;</span>
        </h2>
        <p class="mt-1 text-sm text-slate-500">{{ $slot }}</p>
    </a>
@else
    <div class="rounded-xl border border-dashed border-slate-300 bg-white/60 p-5">
        <h2 class="flex items-center justify-between font-semibold text-slate-500">
            {{ $titulo }}
            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500">Próximamente</span>
        </h2>
        <p class="mt-1 text-sm text-slate-400">{{ $slot }}</p>
    </div>
@endif
