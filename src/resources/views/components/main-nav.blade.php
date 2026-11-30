@php
    // El menú de navegación solo aplica a roles con enlaces definidos.
    $tieneNavegacion = in_array(auth()->user()?->rol, ['ADMIN', 'PROFESIONAL', 'CLIENTE'], true);
@endphp

@if ($tieneNavegacion)
    <details class="relative">
        <summary class="flex cursor-pointer list-none items-center gap-2 rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 outline-none transition hover:bg-slate-50"
                 aria-label="Abrir menú de navegación">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
            <span class="hidden sm:inline">Menú</span>
        </summary>
        <div class="absolute left-0 z-10 mt-2 max-h-[70vh] w-56 overflow-y-auto rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
            @include('components.partials.nav-links', [
                'baseClass' => 'block px-4 py-2 text-sm',
                'activeClass' => 'bg-slate-100 font-medium text-slate-900',
                'inactiveClass' => 'text-slate-700 hover:bg-slate-50',
            ])
        </div>
    </details>
@endif
