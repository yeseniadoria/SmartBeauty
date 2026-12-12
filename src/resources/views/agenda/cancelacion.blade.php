@use('App\Models\Configuracion')
@extends('layouts.app')

@section('title', 'Cancelación de reserva')

@section('content')
    <section class="mx-auto max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @if ($resultado === 'CANCELADA_A_TIEMPO')
            <div class="mb-4 grid h-12 w-12 place-items-center rounded-full bg-emerald-100 text-xl font-bold text-emerald-700"
                 aria-hidden="true">
                ✓
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Reserva cancelada</h1>
            <p class="mt-2 text-slate-600">
                Tu hora quedó cancelada con antelación. El cupo se ofrecerá a la lista de espera.
            </p>
        @elseif ($resultado === 'CANCELACION_TARDIA')
            <div class="mb-4 grid h-12 w-12 place-items-center rounded-full bg-amber-100 text-xl font-bold text-amber-700"
                 aria-hidden="true">
                !
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Reserva cancelada</h1>
            <p class="mt-2 text-slate-600">
                La cancelación se registró con poca anticipación y quedará para seguimiento administrativo.
            </p>
        @else
            <h1 class="text-2xl font-bold text-slate-900">No se pudo cancelar la reserva</h1>
            <p class="mt-2 text-slate-600">
                El enlace puede corresponder a una hora ya cancelada, vencida o que ya comenzó.
                Contacta al salón para revisar el estado de tu reserva.
            </p>
        @endif

        <a href="{{ route('login') }}"
           class="mt-6 inline-flex rounded-md bg-pink-600 px-4 py-2 font-semibold text-white hover:bg-pink-700">
            Ir a {{ Configuracion::nombreNegocio() }}
        </a>
    </section>
@endsection
