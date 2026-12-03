@props(['alergenos'])

@if ($alergenos->isNotEmpty())
    <span class="d-inline-flex flex-wrap align-items-center" role="group" aria-label="Alérgenos">
        @foreach ($alergenos as $alergeno)
            <span class="icono-con-ayuda" tabindex="0" data-tooltip title="{{ $alergeno->nombre }}" aria-label="{{ $alergeno->nombre }}" role="img">
                <x-alergeno :nombre="$alergeno->nombre" :alergeno="$alergeno" solo-icono />
            </span>
        @endforeach
    </span>
@else
    <span>Sin alérgenos declarados.</span>
@endif
