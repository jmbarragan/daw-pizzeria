{{-- Clientes (G-06, RF-18): listado con búsqueda, alta, modificación y borrado o anonimización. --}}
<x-plantilla.gestion titulo="Clientes" activa="clientes">
    <x-gestion.ayuda>
        <p>Cada pedido de un invitado crea su propio cliente, así que una misma persona puede salir varias veces. Los
            clientes con cuenta salen una sola vez y su correo no se repite.</p>
        <p class="mb-0">«Borrar» borra del todo a un cliente sin pedidos. Si tiene pedidos, solo se quitan su teléfono,
            su correo y su cuenta, y se conserva el nombre. Con un pedido sin cerrar no se puede borrar, porque hace falta
            su correo para avisarle.</p>
        @unless (auth('personal')->user()->esAdministrador())
            <x-gestion.solicitar-administrador />
        @endunless
    </x-gestion.ayuda>

    <form method="GET" action="{{ route('gestion.clientes') }}" class="d-flex flex-wrap gap-2 mb-3" role="search">
        <label for="buscar" class="visually-hidden">Buscar por nombre o teléfono</label>
        <input type="search" id="buscar" name="buscar" value="{{ $buscar }}" class="form-control" style="max-width: 20rem"
               placeholder="Buscar por nombre o teléfono…">
        <button type="submit" class="btn btn-outline-secondary">Buscar</button>
        @if ($buscar !== '')
            <a href="{{ route('gestion.clientes') }}" class="btn btn-link">Ver todos</a>
        @endif
        <a href="{{ route('gestion.clientes.nuevo') }}" class="btn btn-primary ms-auto">Nuevo cliente</a>
    </form>

    @if ($clientes->isEmpty())
        <p>{{ $buscar === '' ? 'Todavía no hay clientes.' : 'Ningún cliente coincide con la búsqueda.' }}</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle tabla-compacta tabla-clientes">
                <caption class="visually-hidden">Clientes, de los más nuevos a los más antiguos</caption>
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col" class="d-none d-lg-table-cell">Teléfono</th>
                        <th scope="col" class="d-none d-lg-table-cell">Correo</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Pedidos</th>
                        <th scope="col"><span class="visually-hidden">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($clientes as $cliente)
                        <tr>
                            <td class="celda-principal">
                                {{ $cliente->nombre }}
                                <span class="d-block d-lg-none small text-body-secondary">{{ $cliente->telefono ?? '—' }}</span>
                                <span class="d-block d-lg-none small text-body-secondary">{{ $cliente->email ?? '—' }}</span>
                            </td>
                            <td class="d-none d-lg-table-cell">{{ $cliente->telefono ?? '—' }}</td>
                            <td class="d-none d-lg-table-cell text-break">{{ $cliente->email ?? '—' }}</td>
                            <td>{{ $cliente->anonimizado_en ? 'Anonimizado' : ($cliente->esInvitado() ? 'Invitado' : 'Registrado') }}</td>
                            <td>{{ $cliente->pedidos_count }}<span class="d-lg-none small"> {{ $cliente->pedidos_count === 1 ? 'pedido' : 'pedidos' }}</span></td>
                            <td class="text-end acciones-listado acciones-en-columna">
                                @unless ($cliente->anonimizado_en)
                                    <a href="{{ route('gestion.clientes.editar', $cliente) }}" class="btn btn-sm btn-outline-secondary">
                                        <x-iconos.lapiz /> <span class="texto-accion">Editar</span><span class="visually-hidden"> {{ $cliente->nombre }}</span>
                                    </a>
                                    @if (auth('personal')->user()->esAdministrador())
                                        <form method="POST" action="{{ route('gestion.clientes.borrar', $cliente) }}" class="d-inline"
                                              data-confirmar="{{ $cliente->pedidos_count > 0
                                                  ? "«{$cliente->nombre}» tiene pedidos: se quitarán su teléfono, su correo y su cuenta, y se conservará el nombre. ¿Seguir?"
                                                  : "¿Borrar a «{$cliente->nombre}»?" }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <x-iconos.papelera /> <span class="texto-accion">Borrar</span><span class="visually-hidden"> {{ $cliente->nombre }}</span>
                                            </button>
                                        </form>
                                    @endif
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $clientes->links() }}
    @endif
</x-plantilla.gestion>
