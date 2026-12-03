{{--
    Plantilla pública con acceso a la carta, la cuenta y la cesta (RF-03).
    Cada página pasa su título y su descripción para los buscadores (RNF-04).
    Las páginas de error sin sesión disponible pasan :con-cesta="false", y las
    de un pedido concreto (recibido y seguimiento), :indexar="false".
--}}
@props(['titulo', 'descripcion' => 'Pizzas al horno de leña para recoger en el local. Pide en la web y pasa a por tu pedido.', 'conCesta' => true, 'indexar' => true, 'volver' => null])

@php
    $productosEnCesta = $conCesta ? array_sum(session('cesta', [])) : 0;
    $ajustesPie = $conCesta ? app(\App\Servicios\AjustesPublicos::class) : null;
    $telefonoPie = $ajustesPie?->valor('telefono_local');
    $direccionPie = $ajustesPie?->valor('direccion_local');
@endphp

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $descripcion }}">
    @unless ($indexar)
        <meta name="robots" content="noindex">
    @endunless
    <title>{{ $titulo }} · La Focaccia di Trevi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="zona-publica d-flex flex-column min-vh-100">
    <a href="#contenido" class="saltar-al-contenido">Saltar al contenido</a>

    <div class="franja-publica">Pedidos para recoger · Pago en el local</div>
    <header class="cabecera-publica">
        <nav class="navbar container" aria-label="Menú principal">
            <x-volver-movil :destino="$volver ?? url('/')" :solo-con-historial="request()->routeIs('inicio')" />
            <a class="marca-publica" href="{{ url('/') }}" aria-label="La Focaccia di Trevi, inicio">
                <span>La Focaccia</span> <em>di Trevi</em>
            </a>
            <button type="button" class="btn btn-outline-secondary boton-menu" data-abrir-menu aria-expanded="false" aria-controls="menu-publico" aria-label="Menú principal">
                <x-iconos.menu />
            </button>
            <div id="menu-publico" class="panel-menu">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="{{ url('/') }}" @if (request()->routeIs('inicio')) aria-current="page" @endif>Inicio</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ url('/carta') }}" @if (request()->routeIs('carta')) aria-current="page" @endif>Carta</a></li>
                    {{-- las páginas de error sin sesión no saben si hay alguien dentro --}}
                    @if ($conCesta && auth('cliente')->check())
                        <li class="nav-item"><a class="nav-link" href="{{ route('mis-pedidos') }}">Mis pedidos</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('mi-cuenta') }}">Mi cuenta</a></li>
                        <li class="nav-item">
                            <form method="POST" action="{{ route('salir') }}">
                                @csrf
                                <button type="submit" class="nav-link btn btn-link">Salir</button>
                            </form>
                        </li>
                    @else
                        <li class="nav-item"><a class="nav-link" href="{{ route('acceder') }}">Acceder</a></li>
                    @endif
                    @if ($conCesta)
                        <li class="nav-item">
                            <a class="nav-link enlace-cesta" href="{{ url('/cesta') }}">
                                <x-iconos.cesta /> <span>Cesta (<span data-contador-cesta>{{ $productosEnCesta }}</span>)</span>
                            </a>
                        </li>
                    @endif
                </ul>
            </div>
        </nav>
    </header>

    <main id="contenido" class="container py-4 flex-grow-1">
        @if ($conCesta && session('estado'))
            <div class="alert alert-success" role="status">{{ session('estado') }}</div>
        @endif
        @if ($conCesta && session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif
        @if ($conCesta && session('aviso_pizzas'))
            <x-aviso-de-pizzas :maximo="session('aviso_pizzas')"
                               :telefono="app(\App\Servicios\AjustesPublicos::class)->valor('telefono_local')" />
        @endif
        {{ $slot }}
    </main>

    @if ($conCesta)
        <p class="visually-hidden" role="status" aria-live="polite" aria-atomic="true" data-anuncio-cesta></p>
        <aside class="avisos-cesta" aria-label="Avisos de la cesta">
            <template data-plantilla-aviso>
                <div class="aviso-cesta">
                    <p data-mensaje-cesta></p>
                    <a href="{{ route('cesta') }}">Ver cesta</a>
                    <button type="button" class="btn-close" aria-label="Cerrar aviso" data-cerrar-aviso></button>
                </div>
            </template>
        </aside>
    @endif

    <footer class="pie-publico">
        <div class="container">
            <div class="firma-publica">La Focaccia <em>di Trevi</em><p>Un poco de Italia, para llevar.</p></div>
            <div><strong>Nos vemos en el local</strong><p>Pedidos para recoger · Pago al recoger</p>
                @if ($direccionPie)<p>{{ $direccionPie }}</p>@endif
                @if ($telefonoPie)<p><a href="tel:{{ $telefonoPie }}">{{ $telefonoPie }}</a></p>@endif
                <a href="{{ url('/').'#horario' }}" data-destacar="horario">Consultar horarios</a></div>
            <nav aria-label="Información"><a href="{{ route('ayuda') }}"><x-iconos.ayuda /> Ayuda</a><a href="{{ route('privacidad') }}">Política de privacidad</a></nav>
            <p class="nota-pie">Solo cookies técnicas · <a href="{{ route('creditos') }}">Créditos de los recursos</a></p>
        </div>
    </footer>
    @auth('cliente')
        <x-gestion.confirmacion />
    @endauth
</body>
</html>
