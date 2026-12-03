{{-- Calendario de apertura (G-07, RF-19): 14 días seguidos; una fecha sin turnos está cerrada. --}}
<x-plantilla.gestion titulo="Horario" activa="horario">
    <x-gestion.ayuda>
        <p>Cada fila es un turno de apertura. Una fecha sin turnos está cerrada, como un festivo o el día de descanso, y
            con dos turnos tienes turno partido. Los clientes solo pueden elegir recogidas dentro de estos turnos.</p>
        <p>En la vista de escritorio, pulsa el número de la columna «Pedidos» para consultar las recogidas del turno.</p>
        @if (auth('personal')->user()->esAdministrador())
            <p class="mb-0">Antes de quitar un turno o cambiar su horario, revisa las recogidas de los pedidos aceptados.</p>
        @endif
        @unless (auth('personal')->user()->esAdministrador())
            <x-gestion.solicitar-administrador />
        @endunless
    </x-gestion.ayuda>
    <x-gestion.pedidos-del-horario />
    @if (auth('personal')->user()->esAdministrador())
        <details class="ayuda mb-3" @if($errors->has('desde')) open @endif>
            <summary>Establecer horario por defecto</summary>
            <form id="formulario-habitual" class="ayuda-texto" method="POST" action="{{ route('gestion.horario.habitual') }}">
                @csrf
                <p>Prepara primero los turnos de la fecha de inicio. A partir de ella se repetirá ese horario.
                    Si está cerrada, se repetirá el cierre. Las excepciones que hayas editado a mano tienen prioridad.</p>
                <label for="desde-habitual">Fecha de inicio</label>
                <input type="date" id="desde-habitual" name="desde" min="{{ today()->toDateString() }}" value="{{ old('desde', $desde->toDateString()) }}" required>
                <label for="alcance">Repetir</label>
                <select id="alcance" name="alcance"><option value="semanal" @selected(old('alcance') === 'semanal')>Ese día de la semana</option><option value="diario" @selected(old('alcance') === 'diario')>Todos los días</option></select>
                <button class="btn btn-primary">Aplicar desde esta fecha</button>
                @error('desde') <p role="alert">{{ $message }}</p> @enderror
            </form>
        </details>
        <x-gestion.cruces-horario formulario="formulario-habitual" />
    @endif
    <nav class="d-flex flex-wrap gap-2 align-items-center mb-3" aria-label="Fechas del calendario">
        <a href="{{ route('gestion.horario', ['desde' => $desde->copy()->subDays(14)->toDateString()]) }}" class="btn btn-outline-secondary">
            14 días antes
        </a>
        <a href="{{ route('gestion.horario') }}" class="btn btn-outline-secondary">Hoy</a>
        <a href="{{ route('gestion.horario', ['desde' => $desde->copy()->addDays(14)->toDateString()]) }}" class="btn btn-outline-secondary">
            14 días después
        </a>
        <span class="ms-md-auto">Del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }}</span>
    </nav>

    <div class="table-responsive">
        <table class="table align-middle tabla-compacta tabla-horario">
            <caption class="visually-hidden">Turnos de apertura del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }}</caption>
            <thead>
                <tr>
                    <th scope="col">Fecha</th>
                    <th scope="col" class="d-none d-lg-table-cell">Turno</th>
                    <th scope="col">Apertura</th>
                    <th scope="col">Cierre</th>
                    <th scope="col" class="d-none d-lg-table-cell">Pedidos</th>
                    <th scope="col"><span class="visually-hidden">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($dias as $dia)
                    @php
                        $delDia = $turnos->get($dia->toDateString(), collect());
                        $fecha = ucfirst($dia->locale('es')->isoFormat('ddd DD/MM/YYYY'));
                        $pasado = $dia->lt(today());
                    @endphp
                    @forelse ($delDia as $turno)
                        <tr>
                            <th scope="row" class="fecha-horario celda-principal">{{ $loop->first ? $fecha : '' }}<span class="visually-hidden">{{ $loop->first ? '' : $fecha }}</span></th>
                            <td class="d-none d-lg-table-cell">{{ $turno->turno }}</td>
                            <td>{{ substr($turno->hora_apertura, 0, 5) }}</td>
                            <td>{{ substr($turno->hora_cierre, 0, 5) }}</td>
                            <td class="d-none d-lg-table-cell">
                                @if ($turno->pedidos->isNotEmpty())
                                    <button type="button" class="btn btn-sm btn-outline-secondary justify-content-center" data-bs-toggle="modal"
                                            data-bs-target="#pedidos-turno-{{ $turno->id }}">
                                        {{ $turno->pedidos->count() }}<span class="visually-hidden"> pedidos del turno {{ $turno->turno }} del {{ $dia->format('d/m/Y') }}</span>
                                    </button>
                                @else
                                    0
                                @endif
                            </td>
                            <td class="text-end acciones-listado">
                                @if (auth('personal')->user()->esAdministrador())
                                    @if ($loop->last && ! $pasado)
                                        <a href="{{ route('gestion.horario.turnos.nuevo', ['dia' => $dia->toDateString(), 'desde_calendario' => $desde->toDateString()]) }}"
                                           class="btn btn-sm btn-outline-success bg-success-subtle text-success-emphasis border-success-subtle">
                                            <x-iconos.mas /> <span class="texto-accion">Añadir otro turno</span><span class="visually-hidden"> el {{ $dia->format('d/m/Y') }}</span>
                                        </a>
                                    @endif
                                    <a href="{{ route('gestion.horario.turnos.editar', ['turno' => $turno, 'desde_calendario' => $desde->toDateString()]) }}" class="btn btn-sm btn-outline-secondary">
                                        <x-iconos.lapiz /> <span class="texto-accion">Editar</span><span class="visually-hidden"> turno {{ $turno->turno }} del {{ $dia->format('d/m/Y') }}</span>
                                    </a>
                                    <x-gestion.borrar-turno :turno="$turno" :desde="$desde->toDateString()" />
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr class="table-light">
                            <th scope="row" class="fecha-horario celda-principal">{{ $fecha }}</th>
                            <td colspan="4">Cerrado</td>
                            <td class="text-end acciones-listado">
                                @if (auth('personal')->user()->esAdministrador())
                                    @unless ($pasado)
                                        <a href="{{ route('gestion.horario.turnos.nuevo', ['dia' => $dia->toDateString(), 'desde_calendario' => $desde->toDateString()]) }}" class="btn btn-sm btn-outline-primary">
                                            <x-iconos.mas /> <span class="texto-accion">Abrir</span><span class="visually-hidden"> el {{ $dia->format('d/m/Y') }}</span>
                                        </a>
                                    @endunless
                                @endif
                            </td>
                        </tr>
                    @endforelse
                @endforeach
            </tbody>
        </table>
    </div>
    @foreach ($turnos->collapse() as $turno)
        @if ($turno->pedidos->isNotEmpty())
            <x-gestion.pedidos-del-horario :turno="$turno" />
        @endif
    @endforeach
</x-plantilla.gestion>
