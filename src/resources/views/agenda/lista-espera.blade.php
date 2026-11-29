@extends('layouts.app')

@section('title', 'Lista de espera')

@section('nav')
    <a href="{{ route('reservar.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Reservar</a>
    <a href="{{ route('mis-citas.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Mis citas</a>
    <a href="{{ route('lista-espera.index') }}" class="rounded-md bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-900">Lista de espera</a>
@endsection

@section('content')
    @php
        $estados = [
            'EN_COLA' => ['En cola', 'bg-amber-100 text-amber-700'],
            'OFERTADO' => ['Cupo ofrecido', 'bg-pink-100 text-pink-700'],
            'EXPIRADO' => ['Expirado', 'bg-slate-200 text-slate-600'],
            'CONFIRMADO' => ['Confirmado', 'bg-emerald-100 text-emerald-700'],
            'RETIRADO' => ['Retirado', 'bg-slate-200 text-slate-600'],
        ];
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Lista de espera</h1>
        <p class="text-sm text-slate-500">
            Inscríbete en un día y servicio; si se libera un cupo te avisaremos por correo con 15 minutos para confirmarlo.
        </p>
    </div>

    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="mb-4 font-semibold text-slate-900">Inscribirme en la lista</h2>
        <form method="POST" action="{{ route('lista-espera.store') }}" class="grid gap-4 sm:grid-cols-3">
            @csrf
            <label class="block text-sm">
                <span class="mb-1 block font-medium text-slate-700">Servicio</span>
                <select name="servicio_id" required
                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Selecciona un servicio</option>
                    @foreach ($servicios as $servicio)
                        <option value="{{ $servicio->id }}" @selected(old('servicio_id') == $servicio->id)>
                            {{ $servicio->nombre }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label class="block text-sm">
                <span class="mb-1 block font-medium text-slate-700">Fecha deseada</span>
                <input type="date" name="fecha_objetivo" required min="{{ $fechaMin }}"
                       value="{{ old('fecha_objetivo') }}"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </label>

            <div class="flex items-end">
                <button type="submit"
                        class="w-full rounded-md bg-pink-600 px-3 py-2 text-sm font-semibold text-white hover:bg-pink-700">
                    Inscribirme
                </button>
            </div>
        </form>
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-4 py-3 font-semibold">Fecha objetivo</th>
                    <th class="px-4 py-3 font-semibold">Servicio</th>
                    <th class="px-4 py-3 font-semibold">Estado</th>
                    <th class="px-4 py-3 font-semibold">Cupo ofrecido</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($inscripciones as $inscripcion)
                    @php
                        $etiqueta = $estados[$inscripcion->estado] ?? [$inscripcion->estado, 'bg-slate-200 text-slate-700'];
                        $oferta = $inscripcion->ofertas
                            ->first(fn ($o) => $o->estado === \App\Models\OfertaEspera::ESTADO_ENVIADA);
                        $ofertaVigente = $oferta && $oferta->expira_en->isFuture();
                    @endphp
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">
                            {{ $inscripcion->fecha_objetivo->format('d/m/Y') }}
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $inscripcion->servicio?->nombre ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $etiqueta[1] }}">
                                {{ $etiqueta[0] }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @if ($ofertaVigente)
                                <div class="flex flex-col gap-1">
                                    <span class="text-xs text-slate-600">
                                        {{ $oferta->cita?->fecha_inicio?->format('d/m/Y H:i') }}
                                        · expira {{ $oferta->expira_en->format('H:i') }}
                                    </span>
                                    <div class="flex gap-2">
                                        <form method="POST" action="{{ route('lista-espera.aceptar', $oferta->uuid_firma) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="rounded-md bg-pink-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-pink-700">
                                                Aceptar cupo
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('lista-espera.rechazar', $oferta->uuid_firma) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                                Rechazar
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-10 text-center text-slate-500">
                            Aún no tienes inscripciones en la lista de espera.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
