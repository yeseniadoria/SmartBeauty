@use('App\Models\Configuracion')
<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nueva contraseña · {{ Configuracion::nombreNegocio() }}</title>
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
        <p class="mt-3 text-sm text-slate-500">Establece tu nueva contraseña de acceso.</p>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        @if ($errors->any())
            <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ $signedUrl }}" class="space-y-5">
            @csrf

            <div>
                <label for="contrasena" class="mb-1 block text-sm font-medium text-slate-700">Nueva contraseña</label>
                <input id="contrasena" name="contrasena" type="password" required autocomplete="new-password"
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm outline-none focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                <p class="mt-1 text-xs text-slate-500">Mínimo 8 caracteres.</p>
            </div>

            <div>
                <label for="contrasena_confirmation" class="mb-1 block text-sm font-medium text-slate-700">Confirmar contraseña</label>
                <input id="contrasena_confirmation" name="contrasena_confirmation" type="password" required autocomplete="new-password"
                       class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm outline-none focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
            </div>

            <button type="submit"
                    class="w-full rounded-md bg-pink-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-pink-700 focus:outline-none focus:ring-2 focus:ring-pink-300">
                Guardar contraseña
            </button>
        </form>
    </div>
</main>
</body>
</html>
