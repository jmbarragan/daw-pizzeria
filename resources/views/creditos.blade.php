{{-- Procedencia y licencias de los recursos visuales de la web. --}}
<x-plantilla.publica titulo="Créditos de los recursos" descripcion="Procedencia y licencias de las fotografías, fuentes e iconos de La Focaccia di Trevi.">
    <h1>Créditos de los recursos</h1>
    <p>Esta web sirve sus imágenes, fuentes e iconos desde la propia aplicación.</p>
    <h2>Fotografía</h2>
    <p id="foto-margherita">Margherita. <a href="https://unsplash.com/photos/MQUqbmszGGM">Ficha original</a> · <a href="https://unsplash.com/license">Licencia de Unsplash</a>.</p>
    <h3 id="fotos-carta" class="h5">Fotografías de la carta</h3>
    <p>Las fotografías de Pexels y Wikimedia Commons se han recortado y convertido a WebP.</p>
    <ul>
        @foreach (config('fotos-carta') as $producto => [, $archivo, $fotografo, $licencia, $rutaLicencia])
            <li>{{ $producto }} @if ($fotografo) · {{ $fotografo }} @endif ·
                <a href="{{ Str::startsWith($archivo, 'https://') ? $archivo : 'https://commons.wikimedia.org/wiki/File:'.rawurlencode($archivo) }}">Original y atribución de {{ $producto }}</a> ·
                <a href="{{ Str::startsWith($rutaLicencia, 'https://') ? $rutaLicencia : 'https://creativecommons.org/'.$rutaLicencia }}">{{ $licencia }}</a>
            </li>
        @endforeach
    </ul>
    @if (isset($productos) && $productos->isNotEmpty())
        <h3 class="h5">Fotografías del catálogo</h3>
        <ul>
            @foreach ($productos as $producto)
                <li id="credito-producto-{{ $producto->id }}">{{ $producto->nombre }} · {{ preg_replace('/^Imagen orientativa[^.]*\.\s*/u', '', $producto->credito_fotografia) }}</li>
            @endforeach
        </ul>
    @endif
    <h2>Tipografías</h2>
    <p>Cormorant Garamond y DM Sans se distribuyen bajo la SIL Open Font License 1.1.</p>
    <ul><li><a href="{{ asset('licencias/cormorant-garamond.txt') }}">Licencia de Cormorant Garamond</a></li><li><a href="{{ asset('licencias/dm-sans.txt') }}">Licencia de DM Sans</a></li></ul>
    <h2>Iconos</h2>
    <p>Los iconos de navegación, de la cesta y los símbolos adicionales del selector de alérgenos proceden de Bootstrap Icons y se distribuyen bajo la <a href="{{ asset('licencias/bootstrap-icons.txt') }}">licencia MIT</a>.</p>
    <p>Los pictogramas de los 14 alérgenos proceden de <a href="https://github.com/Erudus/erudus-icons">Erudus</a>. Se han agrupado para la carta bajo su <a href="https://github.com/Erudus/erudus-icons/blob/7e25e14a09b1aa0af4f85dc69ebfb03ff99480b7/LICENSE">licencia MIT</a>.</p>
</x-plantilla.publica>
