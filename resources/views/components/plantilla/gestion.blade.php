{{--
    Plantilla de la zona de gestión (pantallas G del diseño). Menú lateral con
    las opciones del rol: el personal ve pedidos, carta, clientes y horario.
    El administrador además ve informes, usuarios y ajustes. La página
    activa se marca con aria-current para los lectores de pantalla. Las
    pantallas de acceso y de contraseña pasan :con-menu="false".
--}}
@props(['titulo', 'usuario' => null, 'activa' => null, 'conMenu' => true, 'volver' => null])

@php
    $usuario ??= auth('personal')->user();
    $opciones = [
        'pedidos' => 'Pedidos',
        'carta' => 'Carta',
        'clientes' => 'Clientes',
        'horario' => 'Horario',
    ];
    if ($usuario?->esAdministrador()) {
        $opciones += ['informes' => 'Informes', 'usuarios' => 'Usuarios', 'ajustes' => 'Ajustes'];
    }
    // la ayuda va la última, para todos los perfiles (RF-09)
    $opciones['mi-cuenta'] = 'Mi cuenta';
    $opciones['ayuda'] = 'Ayuda';
@endphp

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $titulo }} · Gestión · La Focaccia di Trevi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a href="#contenido" class="saltar-al-contenido">Saltar al contenido</a>

    @if (! $conMenu)
        <main id="contenido" class="container py-5" style="max-width: 28rem">
            @if ($volver)
                <x-volver-movil :destino="$volver" />
            @endif
            <p class="fw-bold mb-1">La Focaccia di Trevi · Gestión</p>
            <h1 class="h3 mb-4">{{ $titulo }}</h1>
            {{ $slot }}
        </main>
    @else
    <div class="d-lg-flex min-vh-100">
        <nav class="menu-gestion p-3" aria-label="Menú de gestión">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <x-volver-movil :destino="$volver ?? route('gestion.pedidos')" estilo="btn-outline-light"
                                :solo-con-historial="request()->routeIs('gestion.pedidos')" />
                <p class="text-white fw-bold mb-0">La Focaccia di Trevi</p>
                <button type="button" class="btn btn-outline-light boton-menu" data-abrir-menu aria-expanded="false" aria-controls="menu-gestion" aria-label="Menú de gestión">
                    <x-iconos.menu />
                </button>
            </div>
            <div id="menu-gestion" class="panel-menu pt-3">
            <ul class="nav flex-column">
                @foreach ($opciones as $ruta => $nombre)
                    <li class="nav-item">
                        <a href="{{ url('/gestion/'.$ruta) }}" @class(['nav-link', 'active' => $activa === $ruta])
                           @if ($activa === $ruta) aria-current="page" @endif>@if ($ruta === 'ayuda')<x-iconos.ayuda /> @endif{{ $nombre }}</a>
                    </li>
                @endforeach
            </ul>
            @if ($usuario)
                <p class="text-white small mt-4 mb-1">{{ $usuario->nombre }}</p>
                <form method="POST" action="{{ route('gestion.salir') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm">Cerrar sesión</button>
                </form>
            @endif
            </div>
        </nav>

        <main id="contenido" class="contenido-gestion flex-grow-1 p-3 p-lg-4">
            <h1 class="h3 mb-4">@if ($activa === 'ayuda')<x-iconos.ayuda /> @endif{{ $titulo }}</h1>
            @if (session('estado'))
                <div class="alert alert-success" role="status">{{ session('estado') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
            @endif
            {{ $slot }}
        </main>
    </div>
    @endif
    <footer class="border-top p-3 small">
        <a href="{{ route('privacidad') }}" class="enlace-privacidad">Política de privacidad</a>
    </footer>
    <x-gestion.confirmacion />
</body>
</html>
