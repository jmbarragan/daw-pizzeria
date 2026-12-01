{{-- Página no encontrada: enlace mal copiado o pedido que no existe. --}}
<x-plantilla.publica titulo="Página no encontrada">
    <h1 class="h3">No encontramos esta página</h1>
    <p>Puede que el enlace esté mal copiado o que la página ya no exista. Si buscabas tu pedido, abre el enlace del correo que te enviamos.</p>
    @php($telefono = app(\App\Servicios\AjustesPublicos::class)->valor('telefono_local'))
    <p>Si necesitas ayuda, llama al local @if ($telefono) al <a href="tel:{{ $telefono }}">{{ $telefono }}</a> @endif y te atenderemos.</p>
    <p class="text-center"><a class="btn btn-primary" href="{{ url('/') }}">Volver al inicio</a></p>
</x-plantilla.publica>
