@props(['value' => null])

@if ($value)
    <span class="block whitespace-nowrap font-medium text-slate-700">{{ $value->format('d/m/Y') }}</span>
    <span class="mt-0.5 block whitespace-nowrap text-xs text-slate-500">{{ $value->format('H:i') }}</span>
@else
    <span class="text-slate-400">—</span>
@endif
