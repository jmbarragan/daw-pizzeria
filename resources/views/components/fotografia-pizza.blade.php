{{-- Fotografía ambiental en tres tamaños. Solo la portada pasa prioritaria=true;
     en el resto se retrasa la carga hasta que la imagen está cerca de la vista. --}}
@props(['prioritaria' => false])

<img {{ $attributes->class(['fotografia-pizza']) }}
     src="{{ asset('imagenes/pizza-mesa-960.webp') }}"
     srcset="{{ asset('imagenes/pizza-mesa-480.webp') }} 480w, {{ asset('imagenes/pizza-mesa-960.webp') }} 960w, {{ asset('imagenes/pizza-mesa-1400.webp') }} 1400w"
     sizes="(max-width: 767px) 100vw, 55vw"
     width="1400" height="933"
     alt="Pizza de queso, tomates y romero sobre una tabla de madera"
     @if ($prioritaria) fetchpriority="high" @else loading="lazy" @endif
     decoding="async">
