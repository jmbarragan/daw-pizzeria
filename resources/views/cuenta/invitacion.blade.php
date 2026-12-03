{{-- Alta o asociación del pedido telefónico por su titular. --}}
<x-plantilla.publica titulo="Guardar pedido telefónico" :indexar="false">
    <h1>Guardar el pedido {{ $pedido->codigo }}</h1>
    @if ($cuenta && !auth('cliente')->user()?->is($cuenta))
        <p>Accede con la cuenta de este correo y vuelve a abrir el enlace del mensaje.</p>
        <a class="btn btn-primary" href="{{ route('acceder') }}">Acceder</a>
    @else
        <form method="POST" action="{{ route('invitacion.guardar', $clave) }}">
            @csrf
            @unless ($cuenta)
                <label for="clave">Elige tu contraseña</label>
                <input class="form-control mb-2" type="password" id="clave" name="contrasena" autocomplete="new-password" required>
                <label for="repetida">Repite la contraseña</label>
                <input class="form-control mb-2" type="password" id="repetida" name="contrasena_confirmation" autocomplete="new-password" required>
                @error('contrasena') <p class="text-danger">{{ $message }}</p> @enderror
                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" id="privacidad" name="privacidad" value="1" required @checked(old('privacidad'))>
                    <label class="form-check-label d-inline-block" for="privacidad">He leído la <a href="{{ route('privacidad') }}" target="_blank" rel="noopener">política de privacidad</a>.</label>
                    @error('privacidad') <p class="text-danger">{{ $message }}</p> @enderror
                </div>
            @endunless
            <button class="btn btn-primary">Guardar este pedido en mi cuenta</button>
        </form>
    @endif
</x-plantilla.publica>
