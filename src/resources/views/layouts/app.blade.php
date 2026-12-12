@use('App\Models\Configuracion')
<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel') · {{ Configuracion::nombreNegocio() }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-100 font-sans text-slate-800 antialiased">
<div class="min-h-full">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                @auth
                    <x-main-nav />
                @endauth

                <a href="{{ route('panel') }}" class="flex items-center gap-2">
                    <x-brand-logo variante="pequeno" />
                    <span class="leading-tight">
                        <span class="block font-semibold text-slate-900">{{ Configuracion::nombreNegocio() }}</span>
                        <span class="block text-xs text-slate-500">SmartBeauty</span>
                    </span>
                </a>
            </div>

            <div class="flex items-center gap-3">
                @auth
                    <details class="relative">
                        <summary class="flex cursor-pointer list-none items-center gap-2 outline-none">
                            <span class="hidden text-right sm:block">
                                <span class="block text-sm font-medium text-slate-900">{{ auth()->user()->nombre }}</span>
                                <span class="block text-xs text-slate-500">{{ auth()->user()->rol }}</span>
                            </span>
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-pink-100 text-sm font-semibold text-pink-700">
                                {{ mb_substr(auth()->user()->nombre, 0, 1) }}
                            </span>
                        </summary>
                        <div class="absolute right-0 z-10 mt-2 w-52 overflow-hidden rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                            <div class="border-b border-slate-100 px-4 py-2 sm:hidden">
                                <p class="text-sm font-medium text-slate-900">{{ auth()->user()->nombre }}</p>
                                <p class="text-xs text-slate-500">{{ auth()->user()->rol }}</p>
                            </div>
                            @if (auth()->user()->esAdmin())
                                <a href="{{ route('admin.configuraciones.index') }}"
                                   class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                    Configuración
                                </a>
                                <a href="{{ route('admin.mantenimiento.index') }}"
                                   class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                    Mantenimiento
                                </a>
                                <div class="my-1 border-t border-slate-100"></div>
                            @endif
                            @if (Route::has('perfil.edit') && auth()->user()->esProfesional())
                                <a href="{{ route('perfil.edit') }}"
                                   class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                    Mi perfil
                                </a>
                            @endif
                            <a href="{{ route('perfil.contrasena.edit') }}"
                               class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                Cambiar contraseña
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"
                                        class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50">
                                    Salir
                                </button>
                            </form>
                        </div>
                    </details>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @auth
            <nav aria-label="Navegación de la aplicación" class="mb-6 flex flex-wrap items-center gap-2">
                @unless (request()->routeIs('panel'))
                    <a href="{{ route('panel') }}"
                       data-history-back
                       class="inline-flex items-center gap-1 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:border-pink-300 hover:bg-pink-50 hover:text-pink-700">
                        <span aria-hidden="true">&larr;</span>
                        Volver
                    </a>
                @endunless
                <a href="{{ route('panel') }}"
                   class="inline-flex items-center rounded-md border border-pink-200 bg-pink-50 px-3 py-2 text-sm font-medium text-pink-700 transition hover:border-pink-300 hover:bg-pink-100">
                    Inicio
                </a>
            </nav>
        @endauth

        @if (session('status'))
            <div class="mb-6 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @yield('content')
    </main>
</div>
<script>
    (() => {
        const backLink = document.querySelector('[data-history-back]');

        if (backLink) {
            backLink.addEventListener('click', (event) => {
                if (!document.referrer || window.history.length < 2) return;

                try {
                    if (new URL(document.referrer).origin !== window.location.origin) return;
                } catch {
                    return;
                }

                event.preventDefault();
                window.history.back();
            });
        }

        // Cerrar los menús del encabezado (navegación móvil y usuario) al hacer clic fuera
        const menus = document.querySelectorAll('header details');

        if (menus.length > 0) {
            document.addEventListener('click', (event) => {
                menus.forEach((menu) => {
                    if (menu.open && !menu.contains(event.target)) {
                        menu.open = false;
                    }
                });
            });

            document.addEventListener('keydown', (event) => {
                if (event.key !== 'Escape') return;

                menus.forEach((menu) => {
                    menu.open = false;
                });
            });
        }
    })();
</script>
</body>
</html>
