@extends('layouts.app')

@section('title', 'Reservar hora')

@section('nav')
    <a href="{{ route('reservar.index') }}" class="rounded-md bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-900">Reservar</a>
    <a href="{{ route('mis-citas.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Mis citas</a>
@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900">Reservar hora</h1>
        <p class="text-sm text-slate-500">Elige técnica, adicionales (diseño/retiro) y una especialista disponible.</p>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,22rem)_minmax(0,1fr)]">
        {{-- Selección --}}
        <section class="h-max rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 font-semibold text-slate-900">1 · Servicio</h2>

            <label for="servicio_id" class="mb-1 block text-sm font-medium text-slate-700">Técnica</label>
            <select id="servicio_id"
                    class="mb-4 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
                <option value="" disabled selected>Selecciona…</option>
                @foreach ($servicios as $servicio)
                    <option value="{{ $servicio->id }}">
                        {{ $servicio->nombre }} · ${{ number_format($servicio->precio_clp, 0, ',', '.') }} · {{ $servicio->duracion_min }} min
                    </option>
                @endforeach
            </select>

            <div id="bloque-adicionales" class="mb-4 hidden">
                <p class="mb-2 text-sm font-medium text-slate-700">Adicionales</p>
                <div id="lista-adicionales" class="space-y-2 text-sm text-slate-600"></div>
            </div>

            <label for="fecha" class="mb-1 block text-sm font-medium text-slate-700">Fecha</label>
            <input id="fecha" type="date" min="{{ $fechaMin }}" value="{{ $fechaMin }}"
                   class="mb-4 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">

            <div id="cotizacion" class="mb-4 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">
                Selecciona una técnica para ver la duración y el precio.
            </div>

            <button type="button" id="btn-disponibilidad"
                    class="w-full rounded-md bg-pink-600 px-3 py-2 text-sm font-semibold text-white hover:bg-pink-700">
                Ver disponibilidad
            </button>
        </section>

        {{-- Disponibilidad --}}
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 font-semibold text-slate-900">2 · Horario y especialista</h2>

            <div id="mensaje-agenda" class="rounded-lg border border-dashed border-slate-300 px-4 py-10 text-center text-sm text-slate-500">
                Indica técnica y fecha para listar los bloques disponibles.
            </div>

            <div id="slots" class="space-y-2"></div>
        </section>
    </div>

    <script>
        window.SB_CATALOGO = @json($catalogo);
    </script>
    <script>
        (function () {
            const catalogo = window.SB_CATALOGO || {};
            const selectServicio = document.getElementById('servicio_id');
            const bloqueAdicionales = document.getElementById('bloque-adicionales');
            const listaAdicionales = document.getElementById('lista-adicionales');
            const inputFecha = document.getElementById('fecha');
            const cotizacion = document.getElementById('cotizacion');
            const btnDisponibilidad = document.getElementById('btn-disponibilidad');
            const contenedorSlots = document.getElementById('slots');
            const mensajeAgenda = document.getElementById('mensaje-agenda');
            const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const urlDisponibilidad = @json(route('reservar.slots'));
            const urlReservar = @json(route('reservar.store'));

            const formatoClp = (valor) => '$' + Number(valor).toLocaleString('es-CL');

            function adicionalesSeleccionados() {
                return Array.from(listaAdicionales.querySelectorAll('input[type=checkbox]:checked'))
                    .map((input) => Number(input.value));
            }

            function actualizarCotizacion() {
                const servicio = catalogo[selectServicio.value];
                if (!servicio) {
                    cotizacion.textContent = 'Selecciona una técnica para ver la duración y el precio.';
                    return;
                }

                let duracion = Number(servicio.duracion_min);
                let precio = Number(servicio.precio_clp);

                adicionalesSeleccionados().forEach((id) => {
                    const adicional = (servicio.adicionales || []).find((a) => Number(a.id) === id);
                    if (adicional) {
                        duracion += Number(adicional.duracion_min);
                        precio += Number(adicional.precio_clp);
                    }
                });

                const horas = Math.floor(duracion / 60);
                const minutos = duracion % 60;
                cotizacion.innerHTML = '<span class="font-medium text-slate-800">Duración estimada:</span> ' +
                    (horas ? horas + ' h ' : '') + minutos + ' min · ' +
                    '<span class="font-medium text-slate-800">Total:</span> ' + formatoClp(precio);
            }

            function renderAdicionales() {
                const servicio = catalogo[selectServicio.value];
                listaAdicionales.innerHTML = '';

                if (!servicio || !servicio.adicionales || servicio.adicionales.length === 0) {
                    bloqueAdicionales.classList.add('hidden');
                    actualizarCotizacion();
                    return;
                }

                bloqueAdicionales.classList.remove('hidden');

                servicio.adicionales.forEach((adicional) => {
                    const label = document.createElement('label');
                    label.className = 'flex items-center justify-between gap-3 rounded-md border border-slate-200 px-3 py-2';
                    label.innerHTML =
                        '<span class="flex items-center gap-2">' +
                            '<input type="checkbox" value="' + adicional.id + '" class="h-4 w-4 rounded border-slate-300 text-pink-600 focus:ring-pink-500">' +
                            adicional.nombre +
                        '</span>' +
                        '<span class="text-xs text-slate-500">+' + formatoClp(adicional.precio_clp) + '</span>';
                    label.querySelector('input').addEventListener('change', actualizarCotizacion);
                    listaAdicionales.appendChild(label);
                });

                actualizarCotizacion();
            }

            function renderSlots(slots) {
                contenedorSlots.innerHTML = '';

                if (!slots.length) {
                    mensajeAgenda.classList.remove('hidden');
                    mensajeAgenda.textContent = 'No hay bloques disponibles para ese día. Prueba otra fecha.';
                    return;
                }

                mensajeAgenda.classList.add('hidden');

                slots.forEach((slot) => {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = urlReservar;
                    form.className = 'flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3';

                    const campos = {
                        _token: csrf,
                        servicio_id: selectServicio.value,
                        profesional_id: slot.profesional_id,
                        inicio: slot.inicio,
                    };

                    Object.entries(campos).forEach(([nombre, valor]) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = nombre;
                        input.value = valor;
                        form.appendChild(input);
                    });

                    adicionalesSeleccionados().forEach((id) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'adicionales[]';
                        input.value = id;
                        form.appendChild(input);
                    });

                    const info = document.createElement('div');
                    info.className = 'flex items-center gap-3';
                    info.innerHTML =
                        '<span class="rounded-md border border-slate-300 bg-slate-100 px-2.5 py-1 text-sm font-bold text-slate-900">' + slot.hora + '</span>' +
                        '<span class="h-3 w-3 rounded-full" style="background:' + (slot.color || '#EC4899') + '"></span>' +
                        '<span class="text-sm text-slate-600">' + slot.profesional + '</span>';
                    form.appendChild(info);

                    const boton = document.createElement('button');
                    boton.type = 'submit';
                    boton.textContent = 'Reservar';
                    boton.className = 'rounded-md bg-pink-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-pink-700';
                    form.appendChild(boton);

                    contenedorSlots.appendChild(form);
                });
            }

            async function consultarDisponibilidad() {
                if (!selectServicio.value) {
                    mensajeAgenda.classList.remove('hidden');
                    mensajeAgenda.textContent = 'Selecciona una técnica antes de consultar.';
                    return;
                }

                const parametros = new URLSearchParams();
                parametros.set('servicio_id', selectServicio.value);
                parametros.set('fecha', inputFecha.value);
                adicionalesSeleccionados().forEach((id) => parametros.append('adicionales[]', id));

                mensajeAgenda.classList.remove('hidden');
                mensajeAgenda.textContent = 'Consultando disponibilidad…';
                contenedorSlots.innerHTML = '';

                try {
                    const respuesta = await fetch(urlDisponibilidad + '?' + parametros.toString(), {
                        headers: { 'Accept': 'application/json' },
                    });

                    if (!respuesta.ok) {
                        mensajeAgenda.textContent = 'No se pudo consultar la disponibilidad. Revisa los datos ingresados.';
                        return;
                    }

                    const datos = await respuesta.json();
                    renderSlots(datos.slots || []);
                } catch (error) {
                    mensajeAgenda.textContent = 'Error de conexión al consultar la disponibilidad.';
                }
            }

            selectServicio.addEventListener('change', () => {
                renderAdicionales();
                contenedorSlots.innerHTML = '';
                mensajeAgenda.classList.remove('hidden');
                mensajeAgenda.textContent = 'Pulsa «Ver disponibilidad» para listar los bloques.';
            });

            inputFecha.addEventListener('change', () => {
                contenedorSlots.innerHTML = '';
            });

            btnDisponibilidad.addEventListener('click', consultarDisponibilidad);
        })();
    </script>
@endsection
