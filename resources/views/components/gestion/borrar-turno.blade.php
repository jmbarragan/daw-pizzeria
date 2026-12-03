{{-- El alcance se elige con la franja y su fecha siempre a la vista. --}}
@props(['turno', 'desde'])

<button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#borrar-turno-{{ $turno->id }}">
    <x-iconos.papelera /> <span class="texto-accion">Borrar</span><span class="visually-hidden"> turno {{ $turno->turno }} del {{ $turno->dia->format('d/m/Y') }}</span>
</button>
<div class="modal fade" role="dialog" id="borrar-turno-{{ $turno->id }}" tabindex="-1" aria-hidden="true" aria-labelledby="titulo-borrar-{{ $turno->id }}">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content text-start text-wrap" action="{{ route('gestion.horario.turnos.borrar', $turno) }}" method="POST">
            @csrf
            @method('DELETE')
            <input type="hidden" name="desde_calendario" value="{{ $desde }}">
            <div class="modal-header">
                <h2 class="h5 modal-title" id="titulo-borrar-{{ $turno->id }}">Borrar turno</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p>{{ $turno->dia->format('d/m/Y') }} · {{ substr($turno->hora_apertura, 0, 5) }}–{{ substr($turno->hora_cierre, 0, 5) }}</p>
                <fieldset>
                    <legend class="h6">¿En qué fechas quieres quitar esta franja?</legend>
                    @foreach (['fecha' => 'Solo este día', 'semanal' => 'El mismo día de la semana desde esta fecha', 'diario' => 'Todos los días desde esta fecha'] as $alcance => $etiqueta)
                        <div class="form-check">
                            <input type="radio" class="form-check-input" id="borrar-{{ $turno->id }}-{{ $alcance }}" name="alcance"
                                   value="{{ $alcance }}" @checked($loop->first)>
                            <label class="form-check-label" for="borrar-{{ $turno->id }}-{{ $alcance }}">{{ $etiqueta }}</label>
                        </div>
                    @endforeach
                </fieldset>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger">Borrar turno</button>
            </div>
        </form>
    </div>
</div>
