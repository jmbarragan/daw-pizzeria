@props(['formulario'])

@php($origen = $errors->has('cruces_origen'))
@php($madrugada = $errors->has('cruces_madrugada'))
@if ($origen || $madrugada || $errors->has('cruces_horario'))
    <div class="modal fade" id="cruces-horario" role="dialog" tabindex="-1" aria-labelledby="titulo-cruces" aria-hidden="true" data-modal-inicial>
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="h5 modal-title" id="titulo-cruces">Turnos que se solapan</h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    @if ($madrugada)
                        <p>El cierre de un turno de madrugada pisa la apertura de otra jornada. Ajusta la apertura o el cierre para conservar el día de las recogidas.</p>
                    @else
                        <p>Al confirmar, se unirán los horarios que coincidan en estas fechas. Las recogidas que impidan el cambio deben resolverse primero.</p>
                    @endif
                    <ul>
                        @foreach ($errors->get($madrugada ? 'cruces_madrugada' : ($origen ? 'cruces_origen' : 'cruces_horario')) as $fecha)
                            <li>{{ \Illuminate\Support\Carbon::parse($fecha)->format('d/m/Y') }}</li>
                        @endforeach
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" data-bs-dismiss="modal" class="btn btn-outline-secondary">Cancelar</button>
                    @unless ($madrugada)
                        <button type="submit" form="{{ $formulario }}" name="{{ $origen ? 'confirmacion_origen' : 'confirmacion_horario' }}"
                            value="{{ $errors->first($origen ? 'firma_origen' : 'firma_horario') }}"
                            class="btn btn-primary">Confirmar ampliación</button>
                    @endunless
                </div>
            </div>
        </div>
    </div>
@endif
