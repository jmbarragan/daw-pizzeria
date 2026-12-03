<?php

/** Gestión del perfil propio y permisos del personal sobre la carta. */

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Usuario;
use App\Notifications\VerificarCorreoDeCliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Comprueba los controles también por petición directa. */
class PerfilYPermisosTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> Conexión que se revierte al acabar cada prueba. */
    protected $connectionsToTransact = ['gestion'];

    /**
     * La dirección nueva requiere la clave actual y una nueva verificación.
     *
     * @return void
     */
    public function test_el_cliente_verifica_su_correo_nuevo(): void
    {
        DB::setDefaultConnection('gestion');
        Notification::fake();
        $clave = $this->contrasenaDePrueba();
        $cliente = Cliente::create(['nombre' => 'Cliente de prueba', 'email' => 'cliente@example.test',
            'telefono' => '+34900111222', 'contrasena' => $clave]);
        $cliente->forceFill(['email_verificado_en' => now()])->save();
        $this->actingAs($cliente, 'cliente')->get('/mi-cuenta')->assertOk()->assertSee('Contraseña actual');
        $datos = ['nombre' => 'Cliente de prueba', 'email' => 'nueva@example.test', 'telefono' => '+34900111222'];
        $this->put('/mi-cuenta', $datos + ['contrasena_actual' => 'incorrecta'])->assertSessionHasErrors('contrasena_actual');
        $this->assertSame('cliente@example.test', $cliente->refresh()->email);
        $this->put('/mi-cuenta', $datos + ['contrasena_actual' => $clave])->assertRedirect('/acceder');
        $this->assertNull($cliente->refresh()->email_verificado_en);
        Notification::assertSentTo($cliente, VerificarCorreoDeCliente::class);
    }

    /**
     * El empleado cambia su clave y los estados de carta, con el resto de rutas restringidas.
     *
     * @return void
     */
    public function test_el_empleado_solo_cambia_su_clave_y_los_estados_permitidos(): void
    {
        DB::setDefaultConnection('gestion');
        $clave = $this->contrasenaDePrueba();
        $empleado = Usuario::create(['nombre' => 'Personal de prueba', 'email' => 'empleado@example.test',
            'rol' => Usuario::ROL_EMPLEADO, 'activo' => true, 'contrasena' => $clave]);
        $categoria = Categoria::create(['nombre' => 'Pizzas', 'orden' => 1, 'activa' => true]);
        $producto = Producto::create(['nombre' => 'Margherita', 'precio' => '9.50', 'categoria_id' => $categoria->id]);
        $this->actingAs($empleado, 'personal');
        $this->get('/gestion/mi-cuenta')->assertOk()->assertDontSee('name="email"', false);
        $this->get('/gestion/informes')->assertForbidden();
        $this->get('/gestion/informes/pdf')->assertForbidden();
        $this->get('/gestion/carta/productos/nuevo')->assertForbidden();
        $this->delete(route('gestion.carta.productos.borrar', $producto))->assertForbidden();
        $this->post('/gestion/horario/turnos')->assertForbidden();
        $this->patch(route('gestion.carta.productos.estado', $producto), ['estado' => 'agotado'])->assertSessionHasNoErrors();
        $this->patch(route('gestion.carta.productos.estado', $producto), ['estado' => 'retirado'])->assertForbidden();
        $this->patch(route('gestion.carta.categorias.visibilidad', $categoria), ['activa' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse($producto->refresh()->disponible);
        $this->assertNull($producto->retirado_en);
        $this->assertFalse($categoria->refresh()->activa);
        $nueva = $clave.'12';
        $this->put('/gestion/mi-cuenta', ['nombre' => 'Nombre alterado', 'contrasena' => $nueva,
            'contrasena_confirmation' => $nueva, 'contrasena_actual' => $clave])->assertSessionHasNoErrors();
        $this->assertSame('Personal de prueba', $empleado->refresh()->nombre);
        $this->assertTrue(Hash::check($nueva, $empleado->getAuthPassword()));
    }
}
