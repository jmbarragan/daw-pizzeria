{{-- Recuento de una categoría o alérgeno. El tooltip enumera los nombres sin viñetas. --}}
@props(['productos'])

@if ($productos->isNotEmpty())
    <span class="recuento-productos" tabindex="0" data-tooltip data-bs-custom-class="productos-en-tooltip"
          title="{{ $productos->pluck('nombre')->implode("\n") }}">{{ $productos->count() }} {{ $productos->count() === 1 ? 'producto' : 'productos' }}</span>
@else
    <span>0 productos</span>
@endif
