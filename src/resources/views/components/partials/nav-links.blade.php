@php
    /**
     * Fuente única de los enlaces de navegación por rol.
     * Este parcial los define y los renderiza; el contenedor (escritorio o móvil)
     * aporta las clases de estilo mediante las variables $baseClass, $activeClass
     * e $inactiveClass.
     */
    $navEnlaces = match (auth()->user()?->rol) {
        'ADMIN' => [
            ['label' => 'Rendimiento',   'route' => 'admin.dashboard.index',      'pattern' => 'admin.dashboard.*'],
            ['label' => 'Agenda',        'route' => 'admin.agenda.index',          'pattern' => 'admin.agenda.*'],
            ['label' => 'Clientas',      'route' => 'admin.clientes.index',        'pattern' => 'admin.clientes.*'],
            ['label' => 'Lista de espera', 'route' => 'admin.lista-espera.index',  'pattern' => 'admin.lista-espera.*'],
            ['label' => 'Catálogo',      'route' => 'admin.servicios.index',       'pattern' => 'admin.servicios.*'],
            ['label' => 'Adicionales',   'route' => 'admin.adicionales.index',     'pattern' => 'admin.adicionales.*'],
            ['label' => 'Puestos',       'route' => 'admin.puestos.index',         'pattern' => 'admin.puestos.*'],
            ['label' => 'Horarios',      'route' => 'admin.horarios.index',        'pattern' => 'admin.horarios.*'],
            ['label' => 'Calendario',    'route' => 'admin.excepciones.index',     'pattern' => 'admin.excepciones.*'],
            ['label' => 'Retoques',      'route' => 'admin.retoques.index',        'pattern' => 'admin.retoques.*'],
            ['label' => 'Incidentes',    'route' => 'admin.incidentes.index',      'pattern' => 'admin.incidentes.*'],
            ['label' => 'Usuarios',      'route' => 'admin.usuarios.index',        'pattern' => 'admin.usuarios.*'],
        ],
        'PROFESIONAL' => [
            ['label' => 'Mi agenda', 'route' => 'agenda.index', 'pattern' => 'agenda.*'],
            ['label' => 'Mi perfil', 'route' => 'perfil.edit',   'pattern' => 'perfil.edit'],
        ],
        'CLIENTE' => [
            ['label' => 'Reservar',        'route' => 'reservar.index',     'pattern' => 'reservar.*'],
            ['label' => 'Mis citas',       'route' => 'mis-citas.index',    'pattern' => 'mis-citas.*'],
            ['label' => 'Lista de espera', 'route' => 'lista-espera.index', 'pattern' => 'lista-espera.*'],
        ],
        default => [],
    };
@endphp

@foreach ($navEnlaces as $enlace)
    <a href="{{ route($enlace['route']) }}"
       @class([$baseClass ?? '', request()->routeIs($enlace['pattern']) ? ($activeClass ?? '') : ($inactiveClass ?? '')])>
        {{ $enlace['label'] }}
    </a>
@endforeach
