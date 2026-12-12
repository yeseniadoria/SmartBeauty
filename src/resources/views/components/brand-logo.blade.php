@use('App\Models\Configuracion')
@props(['variante' => 'grande'])

@php
    $nombre = Configuracion::nombreNegocio();
    $logo = Configuracion::logoUrl();
    $tamano = $variante === 'pequeno' ? 'h-9 w-9 rounded-lg' : 'h-24 w-24 rounded-2xl';
    $texto = $variante === 'pequeno' ? 'text-base' : 'text-4xl';
@endphp

@if ($logo)
    <img src="{{ $logo }}" alt="{{ $nombre }}" class="{{ $tamano }} object-contain">
@else
    <span class="{{ $tamano }} {{ $texto }} grid place-items-center bg-pink-600 font-bold text-white"
          aria-hidden="true">{{ mb_substr($nombre, 0, 1) }}</span>
@endif
