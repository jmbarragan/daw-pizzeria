{{-- Alta y modificación de un alérgeno del catálogo (RF-17). --}}
@php
    $existe = $alergeno->exists;
@endphp

<x-plantilla.gestion :titulo="$existe ? 'Editar alérgeno' : 'Nuevo alérgeno'" activa="carta">
    <x-gestion.pestanas-carta activa="alergenos" />
    <x-gestion.ayuda>
        <dl class="mb-0">
            <dt>Nombre</dt><dd>De 2 a 40 caracteres y sin repetir otro alérgeno del catálogo.</dd>
            <dt>Lo que ve el cliente</dt><dd>Explica en pocas palabras qué incluye, para que quien tenga una alergia sepa
                si le afecta.</dd>
        </dl>
    </x-gestion.ayuda>

    <form method="POST" novalidate style="max-width: 40rem"
          action="{{ $existe ? route('gestion.carta.alergenos.actualizar', $alergeno) : route('gestion.carta.alergenos.guardar') }}">
        @csrf
        @if ($existe)
            @method('PUT')
        @endif

        <div class="mb-3">
            <label for="nombre" class="form-label">Nombre</label>
            <input type="text" id="nombre" name="nombre" maxlength="40" required
                   value="{{ old('nombre', $alergeno->nombre) }}"
                   @class(['form-control', 'is-invalid' => $errors->has('nombre')])>
            @error('nombre')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4">
            <label for="descripcion" class="form-label">Lo que ve el cliente</label>
            <textarea id="descripcion" name="descripcion" rows="3" maxlength="255" required aria-describedby="ayuda-descripcion"
                      @class(['form-control', 'is-invalid' => $errors->has('descripcion')])>{{ old('descripcion', $alergeno->descripcion) }}</textarea>
            <div id="ayuda-descripcion" class="form-text">
                Sale en la carta junto al nombre del alérgeno. Por ejemplo: «Leche y sus derivados, incluida la lactosa».
            </div>
            @error('descripcion')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="row g-3 mb-4">
            @php($color = old('color', $alergeno->color ?? (\App\Models\Alergeno::DISTINTIVOS[Str::slug($alergeno->nombre ?? '')] ?? '#555555')))
            <div class="col-12" data-selector-color>
                <button type="button" class="btn btn-outline-secondary boton-color gap-2" aria-expanded="false" aria-controls="panel-color">
                    <span class="marca-estado muestra-color" aria-hidden="true"></span>
                    Elegir color
                </button>
                <div id="panel-color" class="panel-color">
                    <div class="d-flex flex-wrap gap-3">
                        <div>
                            <label for="color" class="form-label">Color</label>
                            <input type="color" name="color" id="color" class="form-control form-control-color" value="{{ $color }}">
                        </div>
                        <div hidden data-campo-hexadecimal>
                            <label for="color-hexadecimal" class="form-label">Código hexadecimal</label>
                            <input type="text" id="color-hexadecimal" class="form-control font-monospace"
                                   size="9" maxlength="7" pattern="#[0-9A-Fa-f]{6}" required autocomplete="off" disabled>
                        </div>
                    </div>
                    <button type="button" class="btn btn-primary confirmar-color mt-2">Aplicar color</button>
                </div>
                @error('color') <p class="text-danger">{{ $message }}</p> @enderror
            </div>
            <fieldset class="col-12">
                <legend class="h6">Icono</legend>
                <div class="d-flex flex-wrap gap-2">
                    @foreach (['' => 'Según el nombre'] + array_combine(
                        array_keys(\App\Models\Alergeno::DISTINTIVOS + \App\Models\Alergeno::ICONOS_ADICIONALES),
                        array_keys(\App\Models\Alergeno::DISTINTIVOS + \App\Models\Alergeno::ICONOS_ADICIONALES)
                    ) as $icono => $texto)
                        <input type="radio" class="btn-check" name="icono" id="icono-{{ $loop->index }}"
                               value="{{ $icono }}" @checked((string) old('icono', $alergeno->icono) === $icono)>
                        <label class="btn btn-outline-secondary justify-content-center" for="icono-{{ $loop->index }}">
                            @if ($icono === '')
                                {{ $texto }}
                            @else
                                <x-alergeno :nombre="$texto" :simbolo="$icono" solo-icono />
                                <span class="visually-hidden">{{ ucfirst(str_replace('-', ' ', $texto)) }}</span>
                            @endif
                        </label>
                    @endforeach
                </div>
                @error('icono') <p class="text-danger">{{ $message }}</p> @enderror
            </fieldset>
        </div>

        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="{{ route('gestion.carta.alergenos') }}" class="btn btn-link">Cancelar</a>
    </form>
</x-plantilla.gestion>
