{{--
    Aviso de abierto o cerrado (RF-02). Se repite en el inicio, la cesta y el
    formulario del pedido: fuera de horario se puede pedir igual, y el aviso
    dice cuándo se revisará; sin ninguna apertura prevista, pide llamar.
--}}
@props(['abierto', 'siguiente', 'telefono' => null])

@php
    /**
     * Cuándo abre un turno, dicho como en una conversación: «hoy a las 20:00»,
     * «mañana a las 13:00» o «el jueves 26 de noviembre a las 20:00».
     *
     * @param  \App\Models\Horario  $turno  próximo turno, con su día y su hora de apertura
     * @return string
     */
    $cuando = function (\App\Models\Horario $turno): string {
        $dia = $turno->dia;
        $hora = substr($turno->hora_apertura, 0, 5);

        if ($dia->isToday()) {
            return "hoy a las {$hora}";
        }
        if ($dia->isTomorrow()) {
            return "mañana a las {$hora}";
        }

        return 'el '.$dia->locale('es')->isoFormat('dddd D [de] MMMM').' a las '.$hora;
    };
@endphp

@if ($abierto)
    <p {{ $attributes->merge(['class' => 'alert alert-success']) }} role="status">
        Ahora abierto, hasta las {{ substr($abierto->hora_cierre, 0, 5) }}.
    </p>
@elseif ($siguiente)
    <p {{ $attributes->merge(['class' => 'alert alert-warning']) }} role="status">
        Ahora estamos cerrados; abrimos {{ $cuando($siguiente) }}. Puedes preparar tu pedido cuando quieras y lo revisaremos al abrir. Te confirmaremos si podemos aceptarlo.
    </p>
@else
    <p {{ $attributes->merge(['class' => 'alert alert-warning']) }} role="status">
        Ahora no tenemos fechas de apertura previstas, así que no podemos recibir pedidos por la web.
        @if ($telefono)
            Llámanos al <a href="tel:{{ $telefono }}">{{ $telefono }}</a>.
        @endif
    </p>
@endif
