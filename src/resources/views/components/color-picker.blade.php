@props(['name' => 'color_agenda', 'value' => '#EC4899'])

@php
    $presets = ['#EC4899', '#8B5CF6', '#0EA5E9', '#10B981', '#F59E0B', '#EF4444', '#6366F1', '#14B8A6'];
    $actual = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $value) ? $value : '#EC4899';
@endphp

{{-- Selector de color amigable: paleta nativa + presets de un clic. --}}
<div data-color-picker class="flex flex-wrap items-center gap-3">
    <input type="color" name="{{ $name }}" data-color-input value="{{ $actual }}"
           class="h-9 w-12 cursor-pointer rounded-md border border-slate-300 bg-white p-1">

    <div class="flex flex-wrap items-center gap-1.5">
        @foreach ($presets as $preset)
            <button type="button" data-color-preset="{{ $preset }}" title="{{ $preset }}"
                    aria-label="Usar color {{ $preset }}"
                    class="h-6 w-6 rounded-full ring-1 ring-slate-300 transition hover:scale-110"
                    style="background-color: {{ $preset }}"></button>
        @endforeach
    </div>
</div>

<script>
    (() => {
        if (window.__sbColorPickerListo) return;
        window.__sbColorPickerListo = true;

        document.addEventListener('click', (evento) => {
            const preset = evento.target.closest('[data-color-preset]');
            if (!preset) return;

            const contenedor = preset.closest('[data-color-picker]');
            const input = contenedor ? contenedor.querySelector('[data-color-input]') : null;
            if (input) input.value = preset.getAttribute('data-color-preset');
        });
    })();
</script>
