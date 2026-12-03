{{-- Enlace de acción legible con los estilos del buzón y con los del local. --}}
@props(['url'])
<p><strong><a href="{{ $url }}" class="accion-correo">{{ trim($slot) }}</a></strong></p>
