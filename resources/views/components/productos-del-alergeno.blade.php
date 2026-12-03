{{-- Productos asociados al alérgeno en la carta o en gestión. --}}
@props(['productos', 'nombre', 'contextual' => false])
@if ($productos->isEmpty())
    <span>0 productos</span>
@else
    <details @class(['consulta-alergeno' => $contextual]) @if ($contextual) data-alergeno-contextual @else data-lista-alergeno @endif>
        <summary class="py-2">{{ $productos->count() }} {{ $productos->count() === 1 ? 'producto' : 'productos' }}<span class="visually-hidden"> con {{ $nombre }}</span></summary>
        <ul @class(['panel-alergeno panel-alergeno-oscuro' => $contextual])>
            @foreach ($productos as $producto)
                <li>{{ $producto->nombre }}</li>
            @endforeach
        </ul>
    </details>
@endif
