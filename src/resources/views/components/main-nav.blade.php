<nav class="hidden items-center gap-1 md:flex">
    @include('components.partials.nav-links', [
        'baseClass' => 'rounded-md px-3 py-1.5 text-sm font-medium transition',
        'activeClass' => 'bg-slate-100 text-slate-900',
        'inactiveClass' => 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
    ])
</nav>
