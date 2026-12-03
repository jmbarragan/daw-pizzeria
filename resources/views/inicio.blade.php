{{-- Inicio (P-01, RF-02): estado del local, invitación a la carta y horario de los próximos siete días. --}}
<x-plantilla.publica titulo="Pedidos para recoger">
    <section class="portada-horno" aria-labelledby="titulo-portada">
        <div class="presentacion-horno">
            <p class="antetitulo">Pizzería · Pedidos para recoger</p>
            <h1 id="titulo-portada">Del horno,<br>a tu mesa.</h1>
            <p class="entradilla">Pizzas al horno de leña y focaccias. Tú eliges en la carta; nosotros te avisamos por correo de la hora de recogida.</p>
            <a class="btn btn-lg boton-crema" href="{{ route('carta') }}">Ver la carta <x-iconos.flecha /></a>
            <p class="detalle-recogida"><x-iconos.ubicacion /> Recoge en el local · Paga al recoger</p>
        </div>
        <figure>
            <x-fotografia-pizza :prioritaria="true" />
            <figcaption>El gusto de compartir algo bueno.</figcaption>
        </figure>
    </section>

    <ol class="pasos-pedido" aria-label="Cómo pedir">
        <li><span aria-hidden="true">01</span> Elige tus platos</li>
        <li><span aria-hidden="true">02</span> Recibe la hora por correo</li>
        <li><span aria-hidden="true">03</span> Recoge y disfruta</li>
    </ol>

    <section id="horario" class="visita-local" aria-labelledby="titulo-horario">
        <div>
            <p class="antetitulo">Te esperamos</p>
            <h2>Tu próxima pizza<br>tiene su momento.</h2>
            <p>Consulta el horario antes de pedir. La hora de recogida se confirma por correo.</p>
            <x-estado-del-local :abierto="$abierto" :siguiente="$siguiente" :telefono="$telefono" />
            <a class="btn btn-primary" href="{{ route('carta') }}">Elegir mis platos <x-iconos.flecha /></a>
        </div>
        <div class="horario-local">
        <h2 id="titulo-horario" class="h4"><x-iconos.reloj /> Horario de los próximos días</h2>
        <dl class="row mb-0 border-top pt-2">
            @foreach ($dias as $fecha => $turnos)
                @php($dia = \Illuminate\Support\Carbon::parse($fecha))
                <dt @class(['col-5', 'fw-bold' => $dia->isToday(), 'fw-normal' => ! $dia->isToday()])>
                    {{ $dia->isToday() ? 'Hoy' : ucfirst($dia->locale('es')->isoFormat('dddd D/MM')) }}
                </dt>
                <dd class="col-7 mb-2">
                    @forelse ($turnos as $turno)
                        {{ substr($turno->hora_apertura, 0, 5) }}–{{ substr($turno->hora_cierre, 0, 5) }} @if (! $loop->last) y @endif
                    @empty
                        Cerrado
                    @endforelse
                </dd>
            @endforeach
        </dl>
        </div>
    </section>
</x-plantilla.publica>
