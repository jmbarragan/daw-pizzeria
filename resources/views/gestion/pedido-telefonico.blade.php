{{-- Alta de un pedido telefónico (RF-14): nace aceptado, con su hora de recogida. --}}
<x-plantilla.gestion titulo="Pedido telefónico" activa="pedidos">
    <x-gestion.ayuda>
        <p>Apunta lo que te pide el cliente: su nombre, su teléfono y las unidades de cada producto. El correo es
            opcional; si lo das, le llega la confirmación con la hora y el enlace para seguir el pedido.</p>
        <p class="mb-0">El pedido queda aceptado para el primer día con huecos y la hora que elijas. Aquí no hay
            máximo de pizzas: los pedidos grandes son justo los que llegan por teléfono.</p>
    </x-gestion.ayuda>

    <p class="d-none d-lg-block"><a href="{{ route('gestion.pedidos') }}">← Volver al panel</a></p>

    @if (! $dia)
        <p class="alert alert-warning">No hay ninguna franja de recogida disponible.</p>
        @if (auth('personal')->user()->esAdministrador())
            <p>Puedes abrir un turno desde <a href="{{ route('gestion.horario') }}">Horario</a>.</p>
        @else
            <x-gestion.solicitar-administrador />
        @endif
    @else
        <form class="mb-3" method="POST" action="{{ route('gestion.pedidos.telefonico.buscar') }}">
            @csrf
            <label for="busqueda">Buscar al cliente por teléfono</label>
            <input type="tel" id="busqueda" name="busqueda" required maxlength="30" value="{{ old('telefono') }}">
            <button class="btn btn-outline-secondary">Buscar</button>
        </form>
        @if (session()->has('coincidencias'))
            <p>{{ session('coincidencias') ? 'Confirma con quien llama qué ficha corresponde.' : 'No hay coincidencias. Puedes apuntar el pedido con sus datos.' }}</p>
            @foreach (session('coincidencias') as $ficha)
                <button type="button" class="btn btn-outline-secondary mb-2" data-ficha='@json($ficha)'>{{ $ficha['nombre'] }} · {{ $ficha['email'] }}</button>
            @endforeach
        @endif
        <form method="POST" action="{{ route('gestion.pedidos.telefonico.guardar') }}" novalidate data-pedido-telefonico>
            @csrf

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="nombre" class="form-label">Nombre</label>
                    <input type="text" id="nombre" name="nombre" maxlength="80" required value="{{ old('nombre') }}"
                           @class(['form-control', 'is-invalid' => $errors->has('nombre')])>
                    @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="telefono" class="form-label">Teléfono</label>
                    <input type="tel" id="telefono" name="telefono" required inputmode="tel" value="{{ old('telefono') }}"
                           @class(['form-control', 'is-invalid' => $errors->has('telefono')])>
                    @error('telefono') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="email" class="form-label">Correo <span class="text-body-secondary">(opcional)</span></label>
                    <input type="email" id="email" name="email" maxlength="254" value="{{ old('email') }}"
                           @class(['form-control', 'is-invalid' => $errors->has('email')])>
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="form-check mb-3">
                <input type="checkbox" class="form-check-input" id="invitar" name="invitar" value="1" @checked(old('invitar'))>
                <label for="invitar" class="form-check-label">El cliente quiere guardar este pedido en su cuenta (requiere correo)</label>
            </div>
            <fieldset class="mb-3">
                <legend class="h5">Productos</legend>
                @error('unidades') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror
                @error('unidades.*') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror
                @foreach ($categorias as $categoria)
                    <h2 class="h6 mt-3">{{ $categoria->nombre }}</h2>
                    <div class="vstack gap-2">
                        @foreach ($categoria->productos as $producto)
                                <div class="linea-telefonica" data-linea-telefonica
                                     data-centimos="{{ str_replace('.', '', (string) $producto->precio) }}">
                                    <label for="unidades-{{ $producto->id }}" class="nombre-telefonico fw-semibold">{{ $producto->nombre }}</label>
                                    @if ($producto->alergenos->isNotEmpty())
                                        <div class="alergenos-telefonico"><x-lista-iconos-alergenos :alergenos="$producto->alergenos->sortBy('nombre')" /></div>
                                    @endif
                                    <div class="unidades-telefonico">
                                        <button hidden type="button" class="btn alert alert-warning mb-0 justify-content-center"
                                                data-unidades="menos" aria-label="Restar una unidad de {{ $producto->nombre }}">−</button>
                                        <input type="number" id="unidades-{{ $producto->id }}" name="unidades[{{ $producto->id }}]"
                                               min="0" max="4294967295" value="{{ old('unidades.'.$producto->id, 0) }}" class="form-control text-center">
                                        <button hidden type="button" class="btn alert alert-info mb-0 justify-content-center"
                                                data-unidades="mas" aria-label="Añadir una unidad de {{ $producto->nombre }}">+</button>
                                        <button hidden type="button" class="btn alert alert-danger mb-0 justify-content-center"
                                                data-unidades="quitar" aria-label="Quitar todas las unidades de {{ $producto->nombre }}"><x-iconos.papelera /></button>
                                    </div>
                                    <div class="precios-telefonico">
                                        <span class="small">{{ number_format((float) $producto->precio, 2, ',', '.') }} €</span>
                                        <div class="card text-white bg-secondary px-2 py-1" hidden data-subtotal>0,00 €</div>
                                    </div>
                                </div>
                        @endforeach
                    </div>
                @endforeach
            </fieldset>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label for="hora" class="form-label">Recogida el {{ $dia->locale('es')->isoFormat('dddd D/MM') }}</label>
                    <select id="hora" name="hora" required @class(['form-select', 'is-invalid' => $errors->has('hora')])>
                        <option value="">Elige la hora…</option>
                        @foreach ($franjas as $franja => $turno)
                            <option value="{{ $franja }}" @selected(old('hora') === $franja)>{{ $franja }}@if ($franja < substr($turno->hora_apertura, 0, 5)) ({{ $dia->copy()->addDay()->format('d/m') }})@endif</option>
                        @endforeach
                    </select>
                    @error('hora') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-8">
                    <label for="observaciones" class="form-label">Observaciones <span class="text-body-secondary">(opcional)</span></label>
                    <input type="text" id="observaciones" name="observaciones" maxlength="255" value="{{ old('observaciones') }}"
                           @class(['form-control', 'is-invalid' => $errors->has('observaciones')])>
                    @error('observaciones') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="resumen-telefonico">
                <button type="submit" class="btn btn-primary">Apuntar pedido</button>
                <div class="card text-white bg-dark px-2 py-2 text-center" hidden data-total-telefonico>
                    <span>Total del pedido</span>
                    <output class="importe-telefonico lh-1 text-break" data-importe-telefonico>0,00 €</output>
                </div>
            </div>
        </form>
    @endif
</x-plantilla.gestion>
