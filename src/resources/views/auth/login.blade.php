@use('App\Models\Configuracion')
<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión · {{ Configuracion::nombreNegocio() }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid h-full place-items-center bg-slate-100 px-4 font-sans text-slate-800 antialiased">
<main class="w-full max-w-md">
    <div class="mb-8 text-center">
        <div class="mb-4 flex justify-center">
            <x-brand-logo />
        </div>
        <h1 class="text-3xl font-bold text-slate-900">{{ Configuracion::nombreNegocio() }}</h1>
        <p class="mt-1 text-xs font-medium uppercase tracking-widest text-slate-400">SmartBeauty</p>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        @if (session('status'))
            <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Correo electrónico</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                       autocomplete="username"
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm outline-none focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium text-slate-700">Contraseña</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm outline-none focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
            </div>

            <div class="flex items-center justify-between">
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" value="1"
                           class="h-4 w-4 rounded border-slate-300 text-pink-600 focus:ring-pink-500">
                    Mantener sesión iniciada
                </label>
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-pink-700 hover:underline">
                    ¿Olvidaste tu contraseña?
                </a>
            </div>

            <button type="submit"
                    class="w-full rounded-md bg-pink-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-pink-700 focus:outline-none focus:ring-2 focus:ring-pink-300">
                Ingresar
            </button>
        </form>
    </div>

    <p class="mt-6 text-center text-sm text-slate-500">
        ¿Aún no tienes cuenta?
        <a href="{{ route('registro.create') }}" class="font-medium text-pink-700 hover:underline">Regístrate</a>
    </p>

    <p class="mt-6 text-center text-xs text-slate-400">
        Creado por: Yesenia Doria
    </p>
</main>
</body>
</html>
