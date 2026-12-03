@props(['turno' => null])

@php
    $identificador = $turno ? 'pedidos-turno-'.$turno->id : 'pedidos-afectados';
    if ($turno) {
        $pedidos = $turno->pedidos;
    } else {
        $codigos = collect(session('pedidos_horario', []))
            ->merge($errors->get('pedidos_horario'))
            ->merge(collect(session('recogidas_afectadas', []))->pluck('codigo'))
            ->unique();
        $pedidos = $codigos->isEmpty() ? collect() : \App\Models\Pedido::with('lineas')
            ->whereIn('codigo', $codigos)->orderBy('fecha_prevista')->orderBy('hora_recogida')->get();
    }
@endphp
@if ($pedidos->isNotEmpty())
    <div class="modal fade" id="{{ $identificador }}" role="dialog" tabindex="-1" aria-hidden="true"
         aria-labelledby="titulo-{{ $identificador }}" @unless($turno) data-modal-inicial @endunless>
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="h5 modal-title" id="titulo-{{ $identificador }}">{{ $turno ? 'Pedidos del turno' : 'Pedidos afectados por el cambio' }}</h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    @if ($turno)
                        <p>{{ $turno->dia->format('d/m/Y') }} · {{ substr($turno->hora_apertura, 0, 5) }}–{{ substr($turno->hora_cierre, 0, 5) }}</p>
                    @else
                        <p>Revisa estas recogidas antes de volver a aplicar el cambio.</p>
                    @endif
                    <ul>
                        @foreach ($pedidos as $pedido)
                            @php($resumen = $pedido->lineas->map(fn ($linea) => $linea->cantidad.' × '.$linea->nombre_producto)->implode(' · '))
                            <li class="mb-2">
                                <span tabindex="0" data-tooltip title="{{ $resumen }}">{{ $pedido->codigo }}</span>
                                · {{ $pedido->hora_recogida?->format('d/m/Y H:i') ?? $pedido->fecha_prevista->format('d/m/Y') }}
                                @if (!$turno && in_array($pedido->estado, ['pendiente', 'aceptado', 'listo'], true))
                                    <a class="btn btn-link" href="{{ route('gestion.pedidos.detalle', ['pedido' => $pedido, 'cambiar_recogida' => 1]) }}#cambiar-recogida">Editar recogida</a>
                                @else
                                    <a class="btn btn-link" href="{{ route('gestion.pedidos.detalle', $pedido) }}">Ver pedido</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">{{ $turno ? 'Cerrar' : 'Cancelar cambio de horario' }}</button>
                </div>
            </div>
        </div>
    </div>
@endif
