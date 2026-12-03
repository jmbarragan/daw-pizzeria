{{-- Pestaña Alérgenos de la carta (G-04, RF-17): el catálogo legal, con cuántos productos declara cada uno. --}}
<x-plantilla.gestion titulo="Carta" activa="carta">
    <x-gestion.pestanas-carta activa="alergenos" />
    <x-gestion.ayuda>
        <p>Es el catálogo de los 14 alérgenos que el Reglamento (UE) 1169/2011 obliga a indicar. En la vista de escritorio puedes consultar cuántos productos declaran cada uno.</p>
        @if (auth('personal')->user()->esAdministrador())
            <p class="mb-0">Un alérgeno que declara algún producto debe desvincularse de esos productos antes de borrarlo.</p>
        @endif
        @unless (auth('personal')->user()->esAdministrador())
            <x-gestion.solicitar-administrador />
        @endunless
    </x-gestion.ayuda>

    @if (auth('personal')->user()->esAdministrador())
        <p>
            <a href="{{ route('gestion.carta.alergenos.nuevo') }}" class="btn btn-primary">Nuevo alérgeno</a>
        </p>
    @endif

    @if ($alergenos->isEmpty())
        <p>El catálogo está vacío. La instalación carga los 14 alérgenos del Reglamento (UE) 1169/2011.</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle tabla-compacta tabla-alergenos">
                <caption class="visually-hidden">Catálogo de alérgenos</caption>
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Lo que ve el cliente</th>
                        <th scope="col" class="d-none d-lg-table-cell">Productos</th>
                        <th scope="col"><span class="visually-hidden">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($alergenos as $alergeno)
                        <tr>
                            <td><span class="nombre-alergeno"><x-alergeno :nombre="$alergeno->nombre" :alergeno="$alergeno" solo-icono /> <span>{{ $alergeno->nombre }}</span></span></td>
                            <td class="small celda-principal">{{ $alergeno->descripcion }}</td>
                            <td class="d-none d-lg-table-cell">
                                <x-recuento-productos :productos="$alergeno->productos" />
                            </td>
                            <td class="text-end acciones-listado acciones-en-columna">
                                @if (auth('personal')->user()->esAdministrador())
                                    <a href="{{ route('gestion.carta.alergenos.editar', $alergeno) }}" class="btn btn-sm btn-outline-secondary">
                                        <x-iconos.lapiz /> <span class="texto-accion">Editar</span><span class="visually-hidden"> {{ $alergeno->nombre }}</span>
                                    </a>
                                    <form method="POST" action="{{ route('gestion.carta.alergenos.borrar', $alergeno) }}" class="d-inline"
                                          data-confirmar="¿Borrar «{{ $alergeno->nombre }}» del catálogo?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <x-iconos.papelera /> <span class="texto-accion">Borrar</span><span class="visually-hidden"> {{ $alergeno->nombre }}</span>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $alergenos->links() }}
    @endif
</x-plantilla.gestion>
