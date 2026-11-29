<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel') · SmartBeauty</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-100 font-sans text-slate-800 antialiased">
<div class="min-h-full">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('panel') }}" class="flex items-center gap-2">
                <span class="grid h-9 w-9 place-items-center rounded-lg bg-pink-600 font-bold text-white">S</span>
                <span class="leading-tight">
                    <span class="block font-semibold text-slate-900">SmartBeauty</span>
                    <span class="block text-xs text-slate-500">Lina Diosa Nails</span>
                </span>
            </a>

            <nav class="hidden items-center gap-1 md:flex">
                @yield('nav')
            </nav>

            <div class="flex items-center gap-3">
                @auth
                    <div class="hidden text-right sm:block">
                        <span class="block text-sm font-medium text-slate-900">{{ auth()->user()->nombre }}</span>
                        <span class="block text-xs text-slate-500">{{ auth()->user()->rol }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                            Salir
                        </button>
                    </form>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="mb-6 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>
