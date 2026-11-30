@extends('layouts.app')

@section('title', 'Panel')

@section('nav')
    @if (Route::has('admin.servicios.index'))
        <a href="{{ route('admin.servicios.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Catálogo</a>
    @endif
    @if (Route::has('admin.puestos.index'))
        <a href="{{ route('admin.puestos.index') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Puestos</a>
    @endif
@endsection

@section('content')
    @php
        $etiqueta = match ($usuario->rol) {
            'ADMIN' => ['Administradora', 'bg-pink-100 text-pink-700'],
            'PROFESIONAL' => ['Especialista', 'bg-violet-100 text-violet-700'],
            default => ['Clienta', 'bg-sky-100 text-sky-700'],
        };
    @endphp

    <div class="mb-8 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Hola, {{ $usuario->nombre }}</h1>
            <p class="text-sm text-slate-500">Sesión iniciada como {{ $usuario->email }}</p>
        </div>
        <span class="inline-flex items-center rounded-full px-3 py-1 text-sm font-medium {{ $etiqueta[1] }}">
            {{ $etiqueta[0] }}
        </span>
    </div>

    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @if ($usuario->rol === 'ADMIN')
            <x-panel-card titulo="Rendimiento y ocupación" ruta="admin.dashboard.index">
                Ocupación efectiva, tasa de inasistencia e ingresos recuperados por rango de fechas.
            </x-panel-card>
            <x-panel-card titulo="Catálogo de servicios" ruta="admin.servicios.index">
                Servicios, precios, duraciones y adicionales (niveles de diseño, retiros).
            </x-panel-card>
            <x-panel-card titulo="Adicionales" ruta="admin.adicionales.index">
                Niveles de diseño y retiros con su precio por servicio.
            </x-panel-card>
            <x-panel-card titulo="Puestos y capacidad" ruta="admin.puestos.index">
                Estaciones físicas y parámetros operativos del local.
            </x-panel-card>
            <x-panel-card titulo="Horarios laborales" ruta="admin.horarios.index">
                Bloques de atención por especialista y día de la semana.
            </x-panel-card>
            <x-panel-card titulo="Excepciones de calendario" ruta="admin.excepciones.index">
                Cierres, feriados y aperturas extraordinarias.
            </x-panel-card>
            <x-panel-card titulo="Ciclos de retoque" ruta="admin.retoques.index">
                Fechas estimadas de retorno y recordatorios de fidelización.
            </x-panel-card>
            <x-panel-card titulo="Incidentes" ruta="admin.incidentes.index">
                Bitácora inmutable de cancelaciones tardías y fallas operativas.
            </x-panel-card>
            <x-panel-card titulo="Usuarios y especialistas" ruta="admin.usuarios.index">
                Alta y gestión de administradoras, especialistas y clientas.
            </x-panel-card>
        @elseif ($usuario->rol === 'PROFESIONAL')
            <x-panel-card titulo="Mi agenda" ruta="agenda.index">
                Bloques asignados y estado de cada cita.
            </x-panel-card>
            <x-panel-card titulo="Mi perfil" ruta="perfil.edit">
                Elige el color con el que apareces en la agenda de reservas.
            </x-panel-card>
        @else
            <x-panel-card titulo="Reservar hora" ruta="reservar.index">
                Disponibilidad en tiempo real según especialista y técnica.
            </x-panel-card>
            <x-panel-card titulo="Mis citas" ruta="mis-citas.index">
                Historial, confirmaciones y reprogramaciones.
            </x-panel-card>
            <x-panel-card titulo="Lista de espera" ruta="lista-espera.index">
                Inscríbete y recibe aviso si se libera un cupo para tu día ideal.
            </x-panel-card>
        @endif
    </div>
@endsection
