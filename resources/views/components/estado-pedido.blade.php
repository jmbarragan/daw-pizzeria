{{-- Muestra el estado del pedido con el color que usa su página de seguimiento. --}}
@props(['estado'])
@php($color = \App\Models\Pedido::COLORES_ESTADO[$estado] ?? 'secondary')
<span {{ $attributes->class(['badge text-wrap text-bg-'.$color]) }}>{{ \App\Models\Pedido::ETIQUETAS[$estado] ?? $estado }}</span>
