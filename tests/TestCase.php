<?php

/**
 * Clase base de las pruebas de la aplicación.
 */

namespace Tests;

use App\Models\Usuario;
use App\Servicios\RolDelEncargado;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

/**
 * Base de todas las pruebas de la aplicación.
 */
abstract class TestCase extends BaseTestCase
{
    /**
     * Contraseña de las cuentas que crea la prueba en curso.
     *
     * @var string|null
     */
    private ?string $contrasenaDePrueba = null;

    /**
     * Las vistas se prueban sin compilar los estilos: @vite no busca el
     * manifiesto de public/build, que solo existe tras «npm run build».
     *
     * Las pruebas preparan al personal con la conexión de gestión, que solo
     * puede darlo de alta o cambiarlo con el rol del encargado: se activa al
     * guardar una cuenta, como en las pantallas del administrador. Cada
     * petición a la gestión vuelve después al rol del empleado, así que las
     * pruebas siguen viendo lo que el empleado no puede hacer.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Usuario::saving(fn () => RolDelEncargado::activar());
    }

    /**
     * Contraseña para las cuentas que crea una prueba. Se sortea en cada
     * prueba, así que no queda escrita en el código ni puede confundirse con
     * una contraseña de verdad; dentro de la misma prueba es siempre la misma.
     *
     * @return string
     */
    protected function contrasenaDePrueba(): string
    {
        return $this->contrasenaDePrueba ??= Str::password(16);
    }
}
