@php
    $usuario = auth()->user();
    $rol = $usuario?->rol;
@endphp

<nav class="hidden items-center gap-1 md:flex">
    @if ($rol === 'ADMIN')
        <a href="{{ route('admin.dashboard.index') }}"
           @class(['rounded-md px-3 py-1.5 text-sm font-medium transition', request()->routeIs('admin.dashboard.*') ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'])>
            Rendimiento
        </a>
        <a href="{{ route('admin.servicios.index') }}"
           @class(['rounded-md px-3 py-1.5 text-sm font-medium transition', request()->routeIs('admin.servicios.*') ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'])>
            Catálogo
        </a>
        <a href="{{ route('admin.adicionales.index') }}"
           @class(['rounded-md px-3 py-1.5 text-sm font-medium transition', request()->routeIs('admin.adicionales.*') ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'])>
            Adicionales
        </a>
        <a href="{{ route('admin.puestos.index') }}"
           @class(['rounded-md px-3 py-1.5 text-sm font-medium transition', request()->routeIs('admin.puestos.*') ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'])>
            Puestos
        </a>
        <a href="{{ route('admin.horarios.index') }}"
           @class(['rounded-md px-3 py-1.5 text-sm font-medium transition', request()->routeIs('admin.horarios.*') ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'])>
            Horarios
        </a>
        <a href="{{ route('admin.excepciones.index') }}"
           @class(['rounded-md px-3 py-1.5 text-sm font-medium transition', request()->routeIs('admin.excepciones.*') ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'])>
            Calendario
        </a>
        <a href="{{ route('admin.retoques.index') }}"
           @class(['rounded-md px-3 py-1.5 text-sm font-medium transition', request()->routeIs('admin.retoques.*') ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'])>
            Retoques
        </a>
        <a href="{{ route('admin.incidentes.index') }}"
           @class(['rounded-md px-3 py-1.5 text-sm font-medium transition', request()->routeIs('admin.incidentes.*') ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'])>
            Incidentes
        </a>
        <a href="{{ route('admin.usuarios.index') }}"
           @class(['rounded-md px-3 py-1.5 text-sm font-medium transition', request()->routeIs('admin.usuarios.*') ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'])>
            Usuarios
        </a>
    @elseif ($rol === 'PROFESIONAL')
        <a href="{{ route('agenda.index') }}"
           @class(['rounded-md px-3 py-1.5 text-sm font-medium transition', request()->routeIs('agenda.*') ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'])>
            Mi agenda
        </a>
        <a href="{{ route('perfil.edit') }}"
           @class(['rounded-md px-3 py-1.5 text-sm font-medium transition', request()->routeIs('perfil.edit') || request()->routeIs('perfil.update') ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'])>
            Mi perfil
        </a>
    @elseif ($rol === 'CLIENTE')
        <a href="{{ route('reservar.index') }}"
           @class(['rounded-md px-3 py-1.5 text-sm font-medium transition', request()->routeIs('reservar.*') ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'])>
            Reservar
        </a>
        <a href="{{ route('mis-citas.index') }}"
           @class(['rounded-md px-3 py-1.5 text-sm font-medium transition', request()->routeIs('mis-citas.*') ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'])>
            Mis citas
        </a>
        <a href="{{ route('lista-espera.index') }}"
           @class(['rounded-md px-3 py-1.5 text-sm font-medium transition', request()->routeIs('lista-espera.*') ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'])>
            Lista de espera
        </a>
    @endif
</nav>
