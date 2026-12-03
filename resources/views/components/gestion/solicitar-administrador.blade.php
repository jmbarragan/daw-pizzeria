@php
    $administradores = \App\Models\Usuario::where('activo', true)
        ->where('rol', \App\Models\Usuario::ROL_ADMINISTRADOR)
        ->where('email', '!=', \App\Models\Usuario::CORREO_DEL_RECHAZO_AUTOMATICO)
        ->orderBy('nombre')->pluck('nombre');
@endphp
<p class="mb-0">Para solicitar estos cambios, ponte en contacto con el personal administrador{{ $administradores->isNotEmpty() ? ' ('.$administradores->implode(', ').')' : '' }}.</p>
