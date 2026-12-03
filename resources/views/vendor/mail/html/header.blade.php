{{-- Cabecera con el nombre del local en texto, para buzones que bloquean imágenes. --}}
@props(['url'])
<p class="header"><strong><a href="{{ $url }}">{{ trim($slot) }}</a></strong></p>
