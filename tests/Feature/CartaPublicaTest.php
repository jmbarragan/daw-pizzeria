<?php

/**
 * Pruebas de la carta pública y de añadir a la cesta (RF-01, RF-03, P-02).
 */

namespace Tests\Feature;

use App\Models\Alergeno;
use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La carta es pública: no hace falta iniciar sesión. Cada prueba monta una
 * carta pequeña con pizzas y bebidas.
 */
class CartaPublicaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Categoría de las pizzas.
     *
     * @var Categoria
     */
    private Categoria $pizzas;

    /**
     * Pizza que se puede pedir, con gluten y lácteos.
     *
     * @var Producto
     */
    private Producto $margherita;

    /**
     * Pizza agotada.
     *
     * @var Producto
     */
    private Producto $tartufo;

    /**
     * Monta la carta de las pruebas.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->pizzas = Categoria::create(['nombre' => 'Pizzas', 'orden' => 1, 'activa' => true]);
        $bebidas = Categoria::create(['nombre' => 'Bebidas', 'orden' => 2, 'activa' => true]);
        $gluten = Alergeno::create(['nombre' => 'Gluten', 'descripcion' => 'Cereales con gluten y sus derivados']);
        $lacteos = Alergeno::create(['nombre' => 'Lácteos', 'descripcion' => 'Leche y sus derivados']);

        $this->margherita = Producto::create([
            'categoria_id' => $this->pizzas->id, 'nombre' => 'Margherita', 'precio' => '9.50',
            'descripcion' => 'Tomate, mozzarella fior di latte y albahaca',
        ]);
        $this->margherita->alergenos()->attach([$gluten->id, $lacteos->id]);

        $this->tartufo = Producto::create([
            'categoria_id' => $this->pizzas->id, 'nombre' => 'Tartufo', 'precio' => '14.50', 'disponible' => false,
        ]);
        Producto::create(['categoria_id' => $bebidas->id, 'nombre' => 'Agua mineral', 'precio' => '1.50']);
    }

    /**
     * Las categorías salen en su orden, con precio en euros, descripción y alérgenos.
     *
     * @return void
     */
    public function test_la_carta_muestra_precio_descripcion_y_alergenos(): void
    {
        $this->get('/carta')
            ->assertOk()
            ->assertSee('<title>Carta · La Focaccia di Trevi</title>', false)
            ->assertSeeInOrder(['Pizzas', 'Margherita', 'alergenos.svg#gluten', 'Gluten', 'alergenos.svg#lacteos', 'Lácteos',
                'Tomate, mozzarella fior di latte y albahaca', '9,50 €',
                'Bebidas', 'Agua mineral', 'Sin alérgenos declarados.'])
            ->assertSeeInOrder(['Qué incluye cada alérgeno', 'Gluten', 'Cereales con gluten y sus derivados']);
    }

    /**
     * Un agotado se ve con su aviso, pero sin botón para añadirlo.
     *
     * @return void
     */
    public function test_un_agotado_se_ve_sin_boton(): void
    {
        $html = $this->get('/carta')->assertSee('Tartufo')->assertSee('Agotado')->getContent();

        $fichaTartufo = substr($html, strpos($html, 'id="producto-'.$this->tartufo->id.'"'));
        $fichaTartufo = substr($fichaTartufo, 0, strpos($fichaTartufo, '</li>'));
        $this->assertStringNotContainsString('name="producto"', $fichaTartufo);
    }

    /**
     * Las categorías ocultas y los productos retirados no salen; una categoría
     * vacía, tampoco.
     *
     * @return void
     */
    public function test_ocultos_y_retirados_no_salen(): void
    {
        $postres = Categoria::create(['nombre' => 'Postres', 'orden' => 3, 'activa' => false]);
        Producto::create(['categoria_id' => $postres->id, 'nombre' => 'Tiramisú', 'precio' => '5.00']);
        Producto::create(['categoria_id' => $this->pizzas->id, 'nombre' => 'Diavola', 'precio' => '11.00', 'retirado_en' => now()]);
        Categoria::create(['nombre' => 'Entrantes', 'orden' => 0, 'activa' => true]);

        $this->get('/carta')
            ->assertDontSee('Postres')->assertDontSee('Tiramisú')
            ->assertDontSee('Diavola')
            ->assertDontSee('Entrantes');
    }

    /**
     * Con el mismo orden, las categorías van por nombre.
     *
     * @return void
     */
    public function test_las_categorias_siguen_el_orden(): void
    {
        $focaccias = Categoria::create(['nombre' => 'Focaccias', 'orden' => 0, 'activa' => true]);
        Producto::create(['categoria_id' => $focaccias->id, 'nombre' => 'Focaccia al rosmarino', 'precio' => '6.00']);

        $this->get('/carta')->assertSeeInOrder(['Focaccias', 'Pizzas', 'Bebidas']);
    }

    /**
     * Añadir suma una unidad y la cabecera cuenta las unidades de la cesta.
     *
     * @return void
     */
    public function test_anadir_a_la_cesta(): void
    {
        $this->post('/cesta', ['producto' => $this->margherita->id])
            ->assertRedirect('/carta#producto-'.$this->margherita->id)
            ->assertSessionHas('cesta', [$this->margherita->id => 1]);

        $this->post('/cesta', ['producto' => $this->margherita->id])
            ->assertSessionHas('estado', 'Se ha añadido «Margherita» a la cesta (2 en total).');

        $this->get('/carta')->assertSee('data-contador-cesta>2</span>', false);
    }

    /**
     * Forzar la petición no sirve para añadir un agotado, un retirado ni uno que no existe.
     *
     * @return void
     */
    public function test_no_se_puede_forzar_un_agotado_ni_un_retirado(): void
    {
        $diavola = Producto::create(['categoria_id' => $this->pizzas->id, 'nombre' => 'Diavola', 'precio' => '11.00', 'retirado_en' => now()]);

        $this->post('/cesta', ['producto' => $this->tartufo->id])
            ->assertSessionHas('error', 'Lo sentimos: «Tartufo» se ha agotado.');
        $this->post('/cesta', ['producto' => $diavola->id])
            ->assertSessionHas('error', 'Ese producto ya no está en la carta.');
        $this->post('/cesta', ['producto' => 999])
            ->assertSessionHas('error', 'Ese producto ya no está en la carta.');

        $this->assertSame([], session('cesta', []));
    }

    /**
     * De un mismo producto entran como mucho 20 unidades.
     *
     * @return void
     */
    public function test_como_mucho_veinte_del_mismo_producto(): void
    {
        $this->withSession(['cesta' => [$this->margherita->id => 20]])
            ->post('/cesta', ['producto' => $this->margherita->id])
            ->assertSessionHas('error', 'Ya tienes 20 unidades de «Margherita», que es lo máximo por producto.')
            ->assertSessionHas('cesta', [$this->margherita->id => 20]);
    }

    /**
     * La respuesta JSON cuenta las unidades y no deja un aviso para la página siguiente.
     *
     * @return void
     */
    public function test_anadir_sin_recargar_devuelve_el_total_de_unidades(): void
    {
        $this->withSession(['cesta' => [$this->margherita->id => 2]])
            ->postJson('/cesta', ['producto' => $this->margherita->id])
            ->assertOk()
            ->assertJsonPath('cantidad', 3)
            ->assertJsonPath('mensaje', '«Margherita» añadido a la cesta.')
            ->assertSessionHas('cesta', [$this->margherita->id => 3])
            ->assertSessionMissing('estado');
    }

    /**
     * Pedir JSON no permite saltarse la disponibilidad ni el máximo por producto.
     *
     * @return void
     */
    public function test_respuesta_json_rechaza_agotados_ocultos_y_exceso_de_unidades(): void
    {
        $this->postJson('/cesta', ['producto' => $this->tartufo->id])->assertStatus(422);
        $this->pizzas->update(['activa' => false]);
        $this->postJson('/cesta', ['producto' => $this->margherita->id])
            ->assertStatus(422)->assertJsonPath('mensaje', 'Ese producto ya no está en la carta.');
        $this->assertSame([], session('cesta', []));

        $this->pizzas->update(['activa' => true]);
        $this->withSession(['cesta' => [$this->margherita->id => 20]])
            ->postJson('/cesta', ['producto' => $this->margherita->id])
            ->assertStatus(422)
            ->assertSessionHas('cesta', [$this->margherita->id => 20]);
    }

    /**
     * El pie ofrece ayuda y privacidad también fuera de la carta y del inicio.
     *
     * @return void
     */
    public function test_navegacion_y_privacidad_estan_en_las_paginas_publicas(): void
    {
        foreach (['/', '/carta', '/cesta', '/ayuda', '/privacidad', '/acceder', '/contrasena'] as $ruta) {
            $pagina = $this->get($ruta)->assertOk();
            $html = $pagina->getContent();
            $pie = substr($html, strpos($html, '<footer'));
            $this->assertStringContainsString('href="'.route('privacidad').'"', $pie);
            $this->assertStringContainsString('href="'.route('ayuda').'"', $pie);
            $this->assertStringNotContainsString('fonts.googleapis.com', $html);
        }
    }

    /**
     * Las cantidades de la carta se muestran al volver y se pueden modificar o quitar por JSON.
     *
     * @return void
     */
    public function test_cambiar_y_quitar_unidades_desde_la_carta(): void
    {
        $id = $this->margherita->id;
        $this->withSession(['cesta' => [$id => 2]])
            ->get('/carta')->assertSee('data-cantidad-producto>2</span>', false);

        $this->patchJson('/cesta/'.$id, ['unidades' => 1])
            ->assertOk()->assertJsonPath('unidades', 1)->assertJsonPath('cantidad', 1)
            ->assertSessionHas('cesta', [$id => 1]);
        $this->deleteJson('/cesta/'.$id)
            ->assertOk()->assertJsonPath('unidades', 0)->assertJsonPath('cantidad', 0)
            ->assertSessionHas('cesta', []);
    }

    /**
     * Restar la última unidad desde la carta retira el producto con y sin JavaScript.
     *
     * @return void
     */
    public function test_restar_la_ultima_unidad_desde_la_carta(): void
    {
        $id = $this->margherita->id;
        $this->withSession(['cesta' => [$id => 1]])
            ->patchJson('/cesta/'.$id, ['unidades' => 0, 'origen' => 'carta'])
            ->assertOk()->assertJsonPath('unidades', 0)->assertSessionHas('cesta', []);

        $this->withSession(['cesta' => [$id => 1]])
            ->patch('/cesta/'.$id, ['unidades' => 0, 'origen' => 'carta'])
            ->assertRedirect('/carta#producto-'.$id)->assertSessionHas('cesta', []);

        $this->withSession(['cesta' => [$id => 1]])
            ->patch('/cesta/'.$id, ['unidades' => 0])->assertSessionHasErrors('unidades');
    }
}
