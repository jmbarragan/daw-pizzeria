@props(['nombre', 'soloIcono' => false, 'alergeno' => null, 'simbolo' => null])
@php
    $colores = \App\Models\Alergeno::DISTINTIVOS;
    $adicionales = \App\Models\Alergeno::ICONOS_ADICIONALES;
    $icono = $simbolo ?? $alergeno?->icono ?? Str::slug($nombre);
    $icono = isset($colores[$icono]) || isset($adicionales[$icono]) ? $icono : 'otro';
    $color = $alergeno?->color ?? $colores[$icono] ?? $colores['otro'];
@endphp
<span class="insignia-alergeno" style="--color-alergeno: {{ $color }}" aria-hidden="true">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
         stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
        <use href="{{ isset($adicionales[$icono]) ? asset('img/distintivos.svg').'#'.$icono : asset('img/alergenos.svg').'#'.$icono }}"></use>
    </svg>
</span>
@unless ($soloIcono)
    {{ $nombre }}
@endunless
