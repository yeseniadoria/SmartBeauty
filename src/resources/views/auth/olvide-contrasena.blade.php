@use('App\Models\Configuracion')
<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recuperar contraseña · {{ Configuracion::nombreNegocio() }}</title>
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
        <p class="mt-3 text-sm text-slate-500">Ingresa tu correo y te enviaremos un enlace para restablecer tu contraseña.</p>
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

        <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
            @csrf

            <div>
                <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Correo electrónico</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                       autocomplete="username"
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm outline-none focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
            </div>

            <button type="submit"
                    class="w-full rounded-md bg-pink-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-pink-700 focus:outline-none focus:ring-2 focus:ring-pink-300">
                Enviar enlace de recuperación
            </button>
        </form>
    </div>

    <p class="mt-6 text-center text-sm text-slate-500">
        <a href="{{ route('login') }}" class="font-medium text-pink-700 hover:underline">Volver al inicio de sesión</a>
    </p>
</main>
</body>
</html>
