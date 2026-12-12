@use('App\Models\Configuracion')
@extends('layouts.app')

@section('title', 'Confirmación de reserva')

@section('content')
    <section class="mx-auto max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @if (in_array($resultado, ['confirmada', 'ya_confirmada'], true))
            <div class="mb-4 grid h-12 w-12 place-items-center rounded-full bg-emerald-100 text-xl font-bold text-emerald-700"
                 aria-hidden="true">
                ✓
            </div>
            <h1 class="text-2xl font-bold text-slate-900">
                {{ $resultado === 'confirmada' ? 'Reserva confirmada' : 'Tu reserva ya estaba confirmada' }}
            </h1>
            <p class="mt-2 text-slate-600">
                La hora quedó confirmada. Te esperamos en {{ Configuracion::nombreNegocio() }}.
            </p>
        @else
            <h1 class="text-2xl font-bold text-slate-900">No se pudo confirmar la reserva</h1>
            <p class="mt-2 text-slate-600">
                El enlace puede corresponder a una hora cancelada, vencida o que ya comenzó.
                Contacta al salón para revisar el estado de tu reserva.
            </p>
        @endif

        <a href="{{ route('login') }}"
           class="mt-6 inline-flex rounded-md bg-pink-600 px-4 py-2 font-semibold text-white hover:bg-pink-700">
            Ir a {{ Configuracion::nombreNegocio() }}
        </a>
    </section>
@endsection
