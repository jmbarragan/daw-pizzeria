{{--
    Enlace de la cabecera móvil para volver atrás; en pantallas grandes no se muestra.
    - destino: adónde lleva sin JavaScript o al abrir la página directamente, sin historial.
    - estilo: clase del botón, para que contraste con el fondo de cada cabecera.
    - soloConHistorial: lo deja oculto hasta que app.js comprueba que se ha llegado desde otra página de la misma zona.
--}}
@props(['destino', 'estilo' => 'btn-outline-secondary', 'soloConHistorial' => false])

<a href="{{ $destino }}" class="btn {{ $estilo }} d-lg-none boton-volver" data-volver-movil
   @if ($soloConHistorial) hidden @endif>
    <x-iconos.flecha />
    <span class="visually-hidden">Volver a la página anterior</span>
</a>
