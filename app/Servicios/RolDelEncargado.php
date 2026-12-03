<?php

/**
 * Rol de MySQL del encargado, que la conexión de gestión activa solo cuando hace falta.
 */

namespace App\Servicios;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * El usuario de MySQL del personal (focaccia_gestion) entra solo con
 * rol_empleado, que lee el personal, los ajustes y los bloqueos pero no los
 * cambia. Tiene además concedido rol_encargado, que sí puede, pero no como rol
 * predeterminado: se activa con SET ROLE en las pantallas del administrador y
 * al crear la cuenta del rechazo automático. Otras conexiones (las migraciones
 * o algunas pruebas) no tienen ese rol, ni les hace falta.
 */
class RolDelEncargado
{
    /**
     * Conexión que tiene concedido el rol.
     *
     * @var string
     */
    private const CONEXION = 'gestion';

    /**
     * Activa el rol del encargado junto al del empleado, si la conexión por defecto es la de gestión.
     *
     * @return void
     */
    public static function activar(): void
    {
        if (DB::getDefaultConnection() === self::CONEXION) {
            DB::statement("SET ROLE 'rol_empleado', 'rol_encargado'");
        }
    }

    /**
     * Vuelve al rol predeterminado, el del empleado.
     *
     * @return void
     */
    public static function desactivar(): void
    {
        if (DB::getDefaultConnection() === self::CONEXION) {
            DB::statement('SET ROLE DEFAULT');
        }
    }

    /**
     * Ejecuta algo con el rol activado y lo deja como estaba, aunque falle.
     *
     * @template T
     *
     * @param  Closure(): T  $accion  lo que necesita el rol
     * @return T
     */
    public static function mientras(Closure $accion): mixed
    {
        self::activar();
        try {
            return $accion();
        } finally {
            self::desactivar();
        }
    }
}
