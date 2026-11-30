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

            <div id="leyenda-especialistas" class="mb-4 hidden flex-wrap items-center gap-2"></div>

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
            const leyenda = document.getElementById('leyenda-especialistas');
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

            function colorSeguro(color) {
                return /^#[0-9A-Fa-f]{6}$/.test(color || '') ? color : '#EC4899';
            }

            function conAlfa(hex, alfa) {
                const sufijo = Math.round(Math.min(Math.max(alfa, 0), 1) * 255)
                    .toString(16)
                    .padStart(2, '0');
                return colorSeguro(hex) + sufijo;
            }

            function limpiarSlots() {
                contenedorSlots.innerHTML = '';
                leyenda.innerHTML = '';
                leyenda.classList.add('hidden');
                leyenda.classList.remove('flex');
            }

            function renderSlots(slots) {
                limpiarSlots();

                if (!slots.length) {
                    mensajeAgenda.classList.remove('hidden');
                    mensajeAgenda.textContent = 'No hay bloques disponibles para ese día. Prueba otra fecha.';
                    return;
                }

                mensajeAgenda.classList.add('hidden');

                // Leyenda color → especialista (se arma con las especialistas presentes).
                const especialistas = new Map();
                slots.forEach((slot) => {
                    if (!especialistas.has(String(slot.profesional_id))) {
                        especialistas.set(String(slot.profesional_id), {
                            nombre: slot.profesional,
                            color: colorSeguro(slot.color),
                        });
                    }
                });

                const titulo = document.createElement('span');
                titulo.className = 'text-xs font-semibold uppercase tracking-wide text-slate-500';
                titulo.textContent = 'Especialistas:';
                leyenda.appendChild(titulo);

                especialistas.forEach((especialista) => {
                    const chip = document.createElement('span');
                    chip.className = 'inline-flex items-center gap-2 rounded-full border px-2.5 py-1 text-xs font-medium';
                    chip.style.borderColor = especialista.color;
                    chip.style.backgroundColor = conAlfa(especialista.color, 0.12);
                    chip.style.color = especialista.color;
                    chip.innerHTML =
                        '<span class="h-2.5 w-2.5 rounded-full" style="background:' + especialista.color + '"></span>' +
                        especialista.nombre;
                    leyenda.appendChild(chip);
                });

                leyenda.classList.remove('hidden');
                leyenda.classList.add('flex');

                // Agrupar por horario: encabezado por hora y, debajo, cada especialista disponible en su color.
                const grupos = [];
                const indice = new Map();
                slots.forEach((slot) => {
                    const clave = slot.hora;
                    if (!indice.has(clave)) {
                        indice.set(clave, { hora: slot.hora, slots: [] });
                        grupos.push(indice.get(clave));
                    }
                    indice.get(clave).slots.push(slot);
                });

                grupos.forEach((grupo) => {
                    const encabezado = document.createElement('div');
                    encabezado.className = 'mt-4 mb-1 flex items-center gap-2';
                    encabezado.innerHTML =
                        '<span class="rounded-md bg-slate-900 px-2.5 py-1 text-sm font-bold text-white">' + grupo.hora + '</span>' +
                        '<span class="text-xs font-normal text-slate-400">' +
                        grupo.slots.length + ' ' + (grupo.slots.length === 1 ? 'especialista' : 'especialistas') +
                        '</span>';
                    contenedorSlots.appendChild(encabezado);

                    grupo.slots.forEach((slot) => {
                        const color = colorSeguro(slot.color);

                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = urlReservar;
                        form.className = 'flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white px-4 py-3 shadow-sm';
                        form.style.borderLeft = '4px solid ' + color;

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
                            '<span class="rounded-full px-2.5 py-1 text-xs font-medium" style="background:' + conAlfa(color, 0.15) + '; color:' + color + '; border:1px solid ' + conAlfa(color, 0.3) + '">' + slot.profesional + '</span>';
                        form.appendChild(info);

                        const boton = document.createElement('button');
                        boton.type = 'submit';
                        boton.textContent = 'Reservar';
                        boton.className = 'rounded-md px-3 py-1.5 text-sm font-semibold text-white';
                        boton.style.backgroundColor = color;
                        form.appendChild(boton);

                        contenedorSlots.appendChild(form);
                    });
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
                limpiarSlots();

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
                limpiarSlots();
                mensajeAgenda.classList.remove('hidden');
                mensajeAgenda.textContent = 'Pulsa «Ver disponibilidad» para listar los bloques.';
            });

            inputFecha.addEventListener('change', () => {
                limpiarSlots();
            });

            btnDisponibilidad.addEventListener('click', consultarDisponibilidad);
        })();
    </script>
@endsection
