{{-- Preferencia de correo recordado para el acceso indicado. --}}
@props(['perfil'])
<div class="form-check mb-3" data-recordar-correo="{{ $perfil }}" hidden>
    <input class="form-check-input" type="checkbox" id="recordar-correo">
    <label class="form-check-label" for="recordar-correo">Recordar mi correo en este dispositivo</label>
</div>
