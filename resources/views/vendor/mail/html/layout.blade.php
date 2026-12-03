{{-- El idioma y los estilos van en el contenido que recibe el lector de correo. --}}
<div class="fondo-correo" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    {!! $header ?? '' !!}
    {!! Illuminate\Mail\Markdown::parse($slot) !!}
    {!! $footer ?? '' !!}
</div>
