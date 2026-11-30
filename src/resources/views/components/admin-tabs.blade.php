@props(['activa'])

@php
    $tabs = [
        'dashboard' => ['label' => 'Rendimiento', 'ruta' => 'admin.dashboard.index'],
        'agenda' => ['label' => 'Agenda', 'ruta' => 'admin.agenda.index'],
        'clientes' => ['label' => 'Clientas', 'ruta' => 'admin.clientes.index'],
        'lista-espera' => ['label' => 'Lista de espera', 'ruta' => 'admin.lista-espera.index'],
        'servicios' => ['label' => 'Catálogo', 'ruta' => 'admin.servicios.index'],
        'adicionales' => ['label' => 'Adicionales', 'ruta' => 'admin.adicionales.index'],
        'puestos' => ['label' => 'Puestos', 'ruta' => 'admin.puestos.index'],
        'horarios' => ['label' => 'Horarios', 'ruta' => 'admin.horarios.index'],
        'excepciones' => ['label' => 'Calendario', 'ruta' => 'admin.excepciones.index'],
        'retoques' => ['label' => 'Retoques', 'ruta' => 'admin.retoques.index'],
        'incidentes' => ['label' => 'Incidentes', 'ruta' => 'admin.incidentes.index'],
        'usuarios' => ['label' => 'Usuarios', 'ruta' => 'admin.usuarios.index'],
    ];
@endphp

<nav class="mb-6 flex flex-wrap gap-1 border-b border-slate-200" aria-label="Secciones de administración">
    @foreach ($tabs as $clave => $tab)
        @php
            $esActiva = $clave === $activa;
            $clases = $esActiva
                ? 'border-pink-600 text-pink-700'
                : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800';
        @endphp
        <a href="{{ route($tab['ruta']) }}"
           @if ($esActiva) aria-current="page" @endif
           class="-mb-px border-b-2 px-4 py-2.5 text-sm font-medium transition {{ $clases }}">
            {{ $tab['label'] }}
        </a>
    @endforeach
</nav>
