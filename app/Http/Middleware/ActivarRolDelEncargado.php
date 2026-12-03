<?php

/**
 * Middleware de las pantallas del administrador: personal, ajustes y desbloqueos.
 */

namespace App\Http\Middleware;

use App\Servicios\RolDelEncargado;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Activa en MySQL el rol del encargado para esta petición. Sin él, la
 * conexión de gestión no puede dar de alta ni cambiar al personal, ni los
 * ajustes, ni levantar un bloqueo de IP, aunque la aplicación fallara al
 * comprobar quién es administrador.
 */
class ActivarRolDelEncargado
{
    /**
     * Activa el rol y deja seguir la petición.
     *
     * @param  Request  $peticion  petición en curso
     * @param  Closure(Request): Response  $siguiente  resto de la cadena
     * @return Response
     */
    public function handle(Request $peticion, Closure $siguiente): Response
    {
        RolDelEncargado::activar();

        return $siguiente($peticion);
    }
}
