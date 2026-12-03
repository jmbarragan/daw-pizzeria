{{-- El formulario de cuenta usa el menú de la sesión. Los empleados pueden cambiar su contraseña. --}}
@php($plantilla = $personal ? 'plantilla.gestion' : 'plantilla.publica')
<x-dynamic-component :component="$plantilla" titulo="Mi cuenta" activa="mi-cuenta">
    @unless ($personal)
        <h1 class="h2">Mi cuenta</h1>
    @endunless
    <form method="POST" action="{{ route($personal ? 'gestion.mi-cuenta.guardar' : 'mi-cuenta.guardar') }}"
          data-confirmar="¿Quieres guardar estos cambios en tu cuenta?" class="col-lg-7 col-xl-5">
        @csrf
        @method('PUT')
        @if ($editarDatos)
            @foreach (['nombre' => ['Nombre', 'text', 'name'], 'telefono' => ['Teléfono', 'tel', 'tel'], 'email' => ['Correo electrónico', 'email', 'email']] as $campo => [$etiqueta, $tipo, $autocompletar])
                <div class="mb-3">
                    <label class="form-label" for="{{ $campo }}">{{ $etiqueta }}</label>
                    <input @class(['form-control', 'is-invalid' => $errors->has($campo)]) id="{{ $campo }}" name="{{ $campo }}"
                           type="{{ $tipo }}" autocomplete="{{ $autocompletar }}" value="{{ old($campo, $titular->getAttribute($campo)) }}"
                           @required(!$personal || $campo !== 'telefono')>
                    @error($campo)<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @endforeach
        @endif
        <div class="mb-3">
            <label class="form-label" for="contrasena">Contraseña nueva @if ($editarDatos)<span class="text-body-secondary">(opcional)</span>@endif</label>
            <input @class(['form-control', 'is-invalid' => $errors->has('contrasena')]) type="password" id="contrasena"
                   name="contrasena" autocomplete="new-password" @required(!$editarDatos)>
            @error('contrasena')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="repetir-contrasena">Repite la contraseña nueva</label>
            <input class="form-control" type="password" id="repetir-contrasena" name="contrasena_confirmation"
                   autocomplete="new-password" @required(!$editarDatos)>
        </div>
        <div class="mb-3">
            <label class="form-label" for="contrasena-actual">Contraseña actual</label>
            <input @class(['form-control', 'is-invalid' => $errors->has('contrasena_actual')]) type="password"
                   id="contrasena-actual" name="contrasena_actual" autocomplete="current-password" required>
            @error('contrasena_actual')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button class="btn btn-primary" type="submit">Guardar cambios</button>
    </form>
</x-dynamic-component>
