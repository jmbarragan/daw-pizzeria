{{-- Carta pública (P-02, RF-01): por categorías, con precio, descripción y alérgenos de cada producto. --}}
<x-plantilla.publica titulo="Carta" descripcion="Carta de pizzas, focaccias, entrantes, postres y bebidas para recoger en el local, con los alérgenos de cada plato.">
    <div class="cabecera-carta">
        <div>
            <p class="antetitulo">La Focaccia di Trevi</p>
            <h1>La carta</h1>
            <p>Pizzas, focaccias y algo más.<br>Elige lo que te apetezca; te esperamos en el local.</p>
        </div>
        <figure><x-fotografia-pizza /><figcaption>Margherita · imagen ilustrativa</figcaption></figure>
    </div>

    @if ($categorias->isEmpty())
        <p>Estamos preparando la carta. Vuelve en un rato.</p>
    @else
        <nav aria-label="Secciones de la carta" class="categorias-carta mb-4">
            <ul class="nav nav-pills">
                @foreach ($categorias as $categoria)
                    <li class="nav-item"><a class="nav-link" href="#categoria-{{ $categoria->id }}" data-destacar="categoria-{{ $categoria->id }}">{{ $categoria->nombre }}</a></li>
                @endforeach
            </ul>
        </nav>

        @foreach ($categorias as $categoria)
            <section id="categoria-{{ $categoria->id }}" class="categoria-carta mb-5" aria-labelledby="titulo-categoria-{{ $categoria->id }}">
                <h2 id="titulo-categoria-{{ $categoria->id }}" class="h3 border-bottom pb-2">{{ $categoria->nombre }}</h2>

                <ul class="list-unstyled productos-carta">
                    @foreach ($categoria->productos as $producto)
                        <li id="producto-{{ $producto->id }}" class="producto-carta py-3 border-bottom">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <h3 class="h5 mb-1">{{ $producto->nombre }}</h3>
                                <span class="fw-bold text-nowrap">{{ number_format((float) $producto->precio, 2, ',', '.') }} €</span>
                            </div>

                            @if ($producto->descripcion)
                                <p class="mb-1">{{ $producto->descripcion }}</p>
                            @endif

                            <p class="small mb-2">
                                @if ($producto->alergenos->isEmpty())
                                    Sin alérgenos declarados.
                                @else
                                    Alérgenos: {{ $producto->alergenos->sortBy('nombre')->pluck('nombre')->implode(', ') }}.
                                @endif
                            </p>

                            @if ($producto->disponible)
                                @php($unidades = session('cesta', [])[$producto->id] ?? 0)
                                <div class="controles-carta" data-controles-carta>
                                <form method="POST" action="{{ route('cesta.anadir') }}" data-anadir-cesta @if ($unidades > 0) hidden @endif>
                                    @csrf
                                    <input type="hidden" name="producto" value="{{ $producto->id }}">
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        <x-iconos.mas /> <span data-texto-boton>Añadir</span><span class="visually-hidden"> {{ $producto->nombre }} a la cesta</span>
                                    </button>
                                </form>
                                <div class="d-flex align-items-center gap-2" data-unidades-carta @if ($unidades === 0) hidden @endif>
                                    <form method="POST" action="{{ route('cesta.cambiar', $producto) }}" data-cambio-cesta>
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="origen" value="carta">
                                        <input type="hidden" name="unidades" value="{{ max(0, $unidades - 1) }}" data-unidades-menos>
                                        <button type="submit" class="btn btn-outline-secondary" aria-label="Una unidad menos de {{ $producto->nombre }}">−</button>
                                    </form>
                                    <span data-cantidad-producto>{{ $unidades }}</span>
                                    <form method="POST" action="{{ route('cesta.cambiar', $producto) }}" data-cambio-cesta>
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="origen" value="carta">
                                        <input type="hidden" name="unidades" value="{{ $unidades + 1 }}" data-unidades-mas>
                                        <button type="submit" class="btn btn-outline-secondary" aria-label="Una unidad más de {{ $producto->nombre }}" @disabled($unidades >= \App\Servicios\Cesta::MAXIMO_POR_PRODUCTO)>+</button>
                                    </form>
                                    <form method="POST" action="{{ route('cesta.quitar', $producto) }}" data-cambio-cesta>
                                        @csrf @method('DELETE')
                                        <input type="hidden" name="origen" value="carta">
                                        <button type="submit" class="btn btn-outline-danger" aria-label="Quitar {{ $producto->nombre }} de la cesta"><x-iconos.papelera /></button>
                                    </form>
                                </div>
                                </div>
                            @else
                                <p class="mb-0"><span class="badge text-bg-secondary">Agotado</span>
                                    <span class="visually-hidden">: hoy no se puede pedir.</span></p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        @if ($alergenos->isNotEmpty())
            <section aria-labelledby="titulo-alergenos" class="mb-4 alergenos-carta">
                <h2 id="titulo-alergenos" class="h4">Qué incluye cada alérgeno</h2>
                <details>
                    <summary>Consultar la información de alérgenos</summary>
                    <dl class="small">
                        @foreach ($alergenos as $alergeno)
                            <dt>{{ $alergeno->nombre }}</dt>
                            <dd>{{ $alergeno->descripcion }}</dd>
                        @endforeach
                    </dl>
                    <p class="small">Si tienes una alergia o una intolerancia, dínoslo en las observaciones del pedido o llámanos antes de pedir.</p>
                </details>
            </section>
        @endif
    @endif
</x-plantilla.publica>
