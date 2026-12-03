{{-- Pestaña Productos de la carta (G-04, RF-16): búsqueda por nombre, filtro por categoría y 15 filas por página. --}}
<x-plantilla.gestion titulo="Carta" activa="carta">
    <x-gestion.pestanas-carta activa="productos" />
    <x-gestion.ayuda>
        <p>Están todos los productos de la carta, también los retirados, ordenados por categoría. Puedes buscar por una
            parte del nombre y filtrar por categoría.</p>
        <dl class="mb-0">
            <dt>Disponible</dt><dd>Sale en la carta y se puede pedir.</dd>
            <dt>Agotado</dt><dd>Sale en la carta, pero no se puede pedir hasta que vuelvas a marcarlo como disponible.</dd>
            <dt>Retirado</dt><dd>Se oculta en la carta y se conserva en los pedidos anteriores. Pulsa su estado para volver a ofrecerlo.</dd>
        </dl>
        @unless (auth('personal')->user()->esAdministrador())
            <x-gestion.solicitar-administrador />
        @endunless
    </x-gestion.ayuda>

    <div class="d-flex flex-wrap gap-2 align-items-end mb-3">
        @if (auth('personal')->user()->esAdministrador())
            <a href="{{ route('gestion.carta.productos.nuevo') }}" class="btn btn-primary">Nuevo producto</a>
        @endif

        <form method="GET" action="{{ route('gestion.carta') }}" class="d-flex flex-wrap gap-2 align-items-end ms-md-auto" role="search">
            <div>
                <label for="buscar" class="form-label small mb-1">Buscar por nombre</label>
                <input type="search" id="buscar" name="buscar" value="{{ $buscar }}" class="form-control" maxlength="60">
            </div>
            <div>
                <label for="categoria" class="form-label small mb-1">Categoría</label>
                <select id="categoria" name="categoria" class="form-select">
                    <option value="">Todas</option>
                    @foreach ($categorias as $opcion)
                        <option value="{{ $opcion->id }}" @selected($categoria === $opcion->id)>{{ $opcion->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-outline-secondary">Buscar</button>
        </form>
    </div>

    @if ($productos->isEmpty())
        <p>{{ $buscar !== '' || $categoria > 0 ? 'Ningún producto coincide con la búsqueda.' : 'Todavía no hay productos en la carta.' }}</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle tabla-compacta tabla-productos">
                <caption class="visually-hidden">Productos de la carta</caption>
                <thead>
                    <tr>
                        <th scope="col" class="d-none d-lg-table-cell">Foto</th>
                        <th scope="col">Producto</th>
                        <th scope="col" class="d-none d-lg-table-cell">Alérgenos</th>
                        <th scope="col" class="d-none d-lg-table-cell">Categoría</th>
                        <th scope="col" class="text-end">Precio</th>
                        <th scope="col">Estado</th>
                        <th scope="col"><span class="visually-hidden">Acciones</span></th>
                    </tr>
                </thead>
                @foreach ($productos->getCollection()->groupBy('categoria_id') as $grupo)
                    <tbody>
                        <tr class="d-lg-none fila-categoria">
                            <th scope="rowgroup" colspan="7">{{ $grupo->first()->categoria->nombre }}</th>
                        </tr>
                        @foreach ($grupo as $producto)
                            <tr>
                                <td class="d-none d-lg-table-cell">
                                    @if ($imagen = $producto->imagen(320))
                                        <img src="{{ $imagen }}" width="56" height="48" class="rounded object-fit-cover" alt="" loading="lazy">
                                    @else
                                        <span class="text-body-secondary">—</span>
                                    @endif
                                </td>
                                <td class="celda-principal">
                                    {{ $producto->nombre }}
                                    @if ($producto->alergenos->isNotEmpty())
                                        <div class="d-lg-none"><x-lista-iconos-alergenos :alergenos="$producto->alergenos->sortBy('nombre')" /></div>
                                    @endif
                                </td>
                                <td class="d-none d-lg-table-cell"><x-lista-iconos-alergenos :alergenos="$producto->alergenos->sortBy('nombre')" /></td>
                                <td class="d-none d-lg-table-cell">{{ $producto->categoria->nombre }}</td>
                                <td class="text-end">{{ number_format((float) $producto->precio, 2, ',', '.') }} €</td>
                                <td>
                                    @php
                                        $actual = $producto->retirado_en ? 'retirado' : ($producto->disponible ? 'disponible' : 'agotado');
                                        $opciones = ['disponible' => ['Disponible', 'success'], 'agotado' => ['Agotado', 'warning'], 'retirado' => ['Retirado', 'danger']];
                                        $siguiente = ['disponible' => 'agotado', 'agotado' => 'retirado', 'retirado' => 'disponible'][$actual];
                                        $administrador = auth('personal')->user()->esAdministrador();
                                        if (!$administrador && $actual === 'agotado') $siguiente = 'disponible';
                                    @endphp
                                    @if (!$administrador && $actual === 'retirado')
                                        <span class="badge text-bg-danger">Retirado</span>
                                    @else
                                    <form method="POST" action="{{ route('gestion.carta.productos.estado', $producto) }}"
                                          data-confirmar="¿Cambiar «{{ $producto->nombre }}» a {{ $opciones[$siguiente][0] }}?">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="estado" value="{{ $siguiente }}">
                                        <button class="btn alert alert-{{ $opciones[$actual][1] }} estado-producto mb-0">{{ $opciones[$actual][0] }}</button>
                                    </form>
                                    @endif
                                </td>
                                <td class="text-end acciones-listado acciones-en-columna">
                                    @if (auth('personal')->user()->esAdministrador())
                                        <a href="{{ route('gestion.carta.productos.editar', $producto) }}" class="btn btn-sm btn-outline-secondary">
                                            <x-iconos.lapiz /> <span class="texto-accion">Editar</span><span class="visually-hidden"> {{ $producto->nombre }}</span>
                                        </a>
                                            <form method="POST" action="{{ route('gestion.carta.productos.borrar', $producto) }}" class="d-inline"
                                                  data-confirmar="¿Borrar «{{ $producto->nombre }}»? Si ya se ha vendido, se retirará de la carta.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <x-iconos.papelera /> <span class="texto-accion">Borrar</span><span class="visually-hidden"> {{ $producto->nombre }}</span>
                                                </button>
                                            </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>

        {{ $productos->links() }}
    @endif
</x-plantilla.gestion>
