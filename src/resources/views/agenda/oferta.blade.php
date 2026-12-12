@use('App\Models\Configuracion')
@extends('layouts.app')

@section('title', 'Oferta de cupo')

@section('content')
    <section class="mx-auto max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @if ($resultado === 'aceptada')
            <div class="mb-4 grid h-12 w-12 place-items-center rounded-full bg-emerald-100 text-xl font-bold text-emerald-700"
                 aria-hidden="true">
                ✓
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Cupo confirmado</h1>
            <p class="mt-2 text-slate-600">
                Reservamos la hora a tu nombre. Puedes revisarla en "Mis citas" al iniciar sesión.
            </p>
        @else
            <h1 class="text-2xl font-bold text-slate-900">El cupo ya no está disponible</h1>
            <p class="mt-2 text-slate-600">
                La oferta venció o ya fue tomada por otra clienta. Puedes volver a inscribirte en la lista de espera.
            </p>
        @endif

        <a href="{{ route('login') }}"
           class="mt-6 inline-flex rounded-md bg-pink-600 px-4 py-2 font-semibold text-white hover:bg-pink-700">
            Ir a {{ Configuracion::nombreNegocio() }}
        </a>
    </section>
@endsection
