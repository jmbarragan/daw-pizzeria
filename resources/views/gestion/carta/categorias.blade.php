{{-- Pestaña Categorías de la carta (G-04, RF-15): en el orden en que salen en la carta pública. --}}
<x-plantilla.gestion titulo="Carta" activa="carta">
    <x-gestion.pestanas-carta activa="categorias" />
    <x-gestion.ayuda>
        <p>Las categorías son las secciones de la carta, en el orden en que las ve el cliente. Una categoría oculta no aparece en la carta, ni sus productos con ella.</p>
        @if (auth('personal')->user()->esAdministrador())
            <p class="mb-0">Usa las flechas para cambiar el orden. Solo se puede borrar una categoría vacía.</p>
        @endif
        @unless (auth('personal')->user()->esAdministrador())
            <x-gestion.solicitar-administrador />
        @endunless
    </x-gestion.ayuda>

    @if (auth('personal')->user()->esAdministrador())
        <p>
            <a href="{{ route('gestion.carta.categorias.nueva') }}" class="btn btn-primary">Nueva categoría</a>
        </p>
    @endif

    @if ($categorias->isEmpty())
        <p>Todavía no hay categorías. Crea la primera para empezar a montar la carta.</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle tabla-compacta tabla-categorias">
                <caption class="visually-hidden">Categorías de la carta, en su orden</caption>
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">En la carta</th>
                        <th scope="col" class="d-none d-lg-table-cell">Productos</th>
                        <th scope="col"><span class="visually-hidden">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categorias as $categoria)
                        <tr>
                            <td class="celda-principal fw-semibold">{{ $categoria->nombre }}</td>
                            <td>
                                <form method="POST" action="{{ route('gestion.carta.categorias.visibilidad', $categoria) }}"
                                      data-confirmar="¿{{ $categoria->activa ? 'Ocultar' : 'Mostrar' }} «{{ $categoria->nombre }}»?">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="activa" value="{{ $categoria->activa ? 0 : 1 }}">
                                    <button class="btn alert alert-{{ $categoria->activa ? 'success' : 'danger' }} boton-visibilidad mb-0 gap-2">
                                        <x-iconos.ojo :visible="$categoria->activa" />
                                        <span class="texto-accion">{{ $categoria->activa ? 'Visible' : 'Oculto' }}</span>
                                    </button>
                                </form>
                            </td>
                            <td class="d-none d-lg-table-cell"><x-recuento-productos :productos="$categoria->productos" /></td>
                            <td class="text-end acciones-listado">
                                @if (auth('personal')->user()->esAdministrador())
                                    <a href="{{ route('gestion.carta.categorias.editar', $categoria) }}" class="btn btn-sm btn-outline-secondary editar-categoria">
                                        <x-iconos.lapiz /> <span class="texto-accion">Editar</span><span class="visually-hidden"> {{ $categoria->nombre }}</span>
                                    </a>
                                    <form method="POST" action="{{ route('gestion.carta.categorias.borrar', $categoria) }}" class="d-inline"
                                          data-confirmar="¿Borrar la categoría «{{ $categoria->nombre }}»?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger borrar-categoria">
                                            <x-iconos.papelera /> <span class="texto-accion">Borrar</span><span class="visually-hidden"> {{ $categoria->nombre }}</span>
                                        </button>
                                    </form>
                                    @foreach (['subir' => '↑', 'bajar' => '↓'] as $direccion => $flecha)
                                        <form method="POST" class="d-inline" action="{{ route('gestion.carta.categorias.orden', $categoria) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn btn-sm btn-outline-secondary justify-content-center ordenar-categoria"
                                                    name="direccion" value="{{ $direccion }}" aria-label="{{ ucfirst($direccion) }} {{ $categoria->nombre }}">{{ $flecha }}</button>
                                        </form>
                                    @endforeach
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $categorias->links() }}
    @endif
</x-plantilla.gestion>
