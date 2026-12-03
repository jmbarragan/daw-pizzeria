<?php

/**
 * Pruebas del calendario de apertura (RF-19, CU-16, pantalla G-07).
 */

namespace Tests\Feature;

use App\Models\Horario;
use App\Models\Usuario;
use App\Servicios\HorarioHabitual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Las fechas se toman a partir de hoy para que las pruebas valgan cualquier
 * día. Los datos se crean en la conexión «gestion», con una empleada.
 */
class HorarioTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Conexión cuya transacción se revierte al acabar cada prueba.
     *
     * @var list<string>
     */
    protected $connectionsToTransact = ['gestion'];

    /**
     * Empleada que gestiona el horario y decide los pedidos de las pruebas.
     *
     * @var Usuario
     */
    private Usuario $empleada;

    /**
     * Entra la empleada con la conexión de gestión.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        DB::setDefaultConnection('gestion');

        $this->empleada = Usuario::create([
            'nombre' => 'Elena Navarro',
            'email' => 'elena.navarro@focaccia.example',
            'contrasena' => $this->contrasenaDePrueba(),
            'rol' => Usuario::ROL_ADMINISTRADOR,
            'activo' => true,
        ]);
        $this->actingAs($this->empleada, 'personal');
    }

    /**
     * Un cierre excepcional y una regla semanal sobreviven al cambio de temporada.
     *
     * @return void
     */
    public function test_temporada_semanal_con_excepcion(): void
    {
        $inicio = today()->addDays(3);
        $this->turno($inicio->toDateString(), 1, '20:00', '01:00');
        $excepcion = $inicio->copy()->addWeek()->toDateString();
        HorarioHabitual::excepcion($excepcion);
        $this->post(route('gestion.horario.habitual'), ['desde' => $inicio->toDateString(), 'alcance' => 'semanal'])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('horarios', ['dia' => $excepcion], 'gestion');
        $this->assertDatabaseHas('horarios', ['dia' => $inicio->copy()->addWeeks(2)->toDateString(), 'hora_cierre' => '01:00:00'], 'gestion');
        $this->assertDatabaseMissing('horarios', ['dia' => $inicio->copy()->addDay()->toDateString()], 'gestion');
    }

    /**
     * Fecha a unos días de hoy, en formato Y-m-d.
     *
     * @param  int  $dias  días desde hoy
     * @return string
     */
    private function dentroDe(int $dias): string
    {
        return today()->addDays($dias)->toDateString();
    }

    /**
     * Turno ya guardado.
     *
     * @param  string  $dia  fecha Y-m-d
     * @param  int  $numero  número de turno del día
     * @param  string  $apertura  hora HH:MM
     * @param  string  $cierre  hora HH:MM
     * @return Horario
     */
    private function turno(string $dia, int $numero, string $apertura, string $cierre): Horario
    {
        return Horario::create(['dia' => $dia, 'turno' => $numero, 'hora_apertura' => $apertura, 'hora_cierre' => $cierre]);
    }

    /**
     * Un pedido aceptado que se recoge en el turno a esa hora.
     *
     * @param  Horario  $turno  turno de la recogida
     * @param  string  $hora  hora de recogida HH:MM
     * @return string código que le pone la base de datos
     */
    private function pedidoAceptado(Horario $turno, string $hora): string
    {
        $cliente = DB::table('clientes')->insertGetId(['nombre' => 'Carla Pons', 'telefono' => '+34100000001']);
        $dia = $turno->dia->toDateString();

        $pedido = DB::table('pedidos')->insertGetId([
            'cliente_id' => $cliente,
            'token_seguimiento' => hash('sha256', $dia.$hora),
            'fecha_prevista' => $dia,
            'estado' => 'aceptado',
            'usuario_id' => $this->empleada->id,
            'horario_id' => $turno->id,
            'decidido_en' => now(),
            'hora_recogida' => "{$dia} {$hora}:00",
        ]);

        return DB::table('pedidos')->where('id', $pedido)->value('codigo');
    }

    /**
     * El calendario enseña 14 días: los que no tienen turnos salen cerrados y
     * el turno partido ocupa dos filas.
     *
     * @return void
     */
    public function test_calendario_con_turno_partido_y_dias_cerrados(): void
    {
        $diaConDosTurnos = $this->dentroDe(2);
        $comida = $this->turno($diaConDosTurnos, 1, '13:00', '16:00');
        $cena = $this->turno($diaConDosTurnos, 2, '20:00', '23:30');
        $codigo = $this->pedidoAceptado($cena, '21:00');

        $respuesta = $this->get("/gestion/horario?desde={$this->dentroDe(0)}")->assertOk();

        $respuesta->assertSeeInOrder(['13:00', '16:00', '20:00', '23:30']);
        $respuesta->assertDontSee('data-bs-target="#pedidos-turno-'.$comida->id.'"', false);
        $respuesta->assertSeeInOrder([
            'data-bs-target="#pedidos-turno-'.$cena->id.'"', 'Añadir otro turno', 'Editar</span>', 'Borrar</span>',
            'id="pedidos-turno-'.$cena->id.'"', 'Pedidos del turno', $codigo, 'Ver pedido',
        ], false);
        $this->assertSame(13, substr_count($respuesta->getContent(), '>Cerrado<'));
    }

    /**
     * El alta pone el siguiente número de turno de la fecha.
     *
     * @return void
     */
    public function test_alta_numera_los_turnos_del_dia(): void
    {
        $dia = $this->dentroDe(3);

        $this->post('/gestion/horario/turnos', ['dia' => $dia, 'hora_apertura' => '13:00', 'hora_cierre' => '16:00'])
            ->assertRedirect("/gestion/horario?desde={$dia}");
        $this->post('/gestion/horario/turnos', ['dia' => $dia, 'hora_apertura' => '20:00', 'hora_cierre' => '23:30'])
            ->assertSessionHas('estado', 'Turno 2 del '.today()->addDays(3)->format('d/m/Y').' añadido.');

        $this->assertSame([1, 2], Horario::whereDate('dia', $dia)->orderBy('turno')->pluck('turno')->all());
    }

    /**
     * La frecuencia elegida en el alta y en la edición usa las horas recién guardadas.
     *
     * @return void
     */
    public function test_repetir_desde_el_formulario_de_turno(): void
    {
        $dia = today()->addDays(7);
        $this->post('/gestion/horario/turnos', [
            'dia' => $dia->toDateString(), 'hora_apertura' => '20:00', 'hora_cierre' => '01:00', 'alcance' => 'semanal',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('horarios', ['dia' => $dia->copy()->addWeek()->toDateString(), 'hora_cierre' => '01:00:00'], 'gestion');
        $this->assertDatabaseMissing('horarios', ['dia' => $dia->copy()->addDay()->toDateString()], 'gestion');

        $turno = Horario::whereDate('dia', $dia)->sole();
        $this->put(route('gestion.horario.turnos.actualizar', $turno), [
            'hora_apertura' => '09:00', 'hora_cierre' => '10:00', 'alcance' => 'diario',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('horarios', ['dia' => $dia->copy()->addDay()->toDateString(), 'hora_cierre' => '10:00:00'], 'gestion');
    }

    /**
     * La apertura de los miércoles se añade a la diaria y los turnos quedan por hora.
     *
     * @return void
     */
    public function test_el_horario_semanal_se_suma_al_general(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 10:00'));
        foreach ([
            ['dia' => '2026-12-04', 'hora_apertura' => '20:00', 'hora_cierre' => '01:00', 'alcance' => 'diario'],
            ['dia' => '2026-12-02', 'hora_apertura' => '12:00', 'hora_cierre' => '15:00', 'alcance' => 'semanal'],
            ['dia' => '2026-12-02', 'hora_apertura' => '09:00', 'hora_cierre' => '09:30', 'alcance' => 'fecha'],
        ] as $datos) {
            $this->post('/gestion/horario/turnos', $datos)->assertSessionHasNoErrors();
        }
        $this->assertSame(['09:00:00', '12:00:00'], Horario::whereDate('dia', '2026-12-02')->orderBy('turno')->pluck('hora_apertura')->all());
        $this->assertSame(['12:00:00', '20:00:00'], Horario::whereDate('dia', '2026-12-09')->orderBy('turno')->pluck('hora_apertura')->all());
    }

    /**
     * Un cruce futuro devuelve las fechas y solo amplía la apertura tras confirmarlo.
     *
     * @return void
     */
    public function test_confirmar_cruces_al_repetir(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 10:00'));
        $this->post('/gestion/horario/turnos', ['dia' => '2026-12-04', 'hora_apertura' => '20:00', 'hora_cierre' => '01:00', 'alcance' => 'diario'])
            ->assertSessionHasNoErrors();
        $datos = ['dia' => '2026-12-02', 'hora_apertura' => '19:00', 'hora_cierre' => '22:00', 'alcance' => 'semanal'];
        $this->post('/gestion/horario/turnos', $datos)->assertSessionHasErrors(['cruces_horario', 'firma_horario']);
        $errores = session('errors');
        $this->assertContains('2026-12-09', $errores->get('cruces_horario'));
        $this->assertDatabaseMissing('horarios', ['dia' => '2026-12-02'], 'gestion');
        $this->post('/gestion/horario/turnos', $datos + ['confirmacion_horario' => $errores->first('firma_horario')])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('horarios', ['dia' => '2026-12-09', 'hora_apertura' => '19:00:00', 'hora_cierre' => '01:00:00'], 'gestion');
    }

    /**
     * La ampliación en la primera fecha conserva el turno que ya existía.
     *
     * @return void
     */
    public function test_confirmar_un_cruce_en_el_dia_de_origen(): void
    {
        $dia = $this->dentroDe(2);
        $turno = $this->turno($dia, 1, '20:00', '23:00');
        $datos = ['dia' => $dia, 'hora_apertura' => '19:00', 'hora_cierre' => '21:00', 'alcance' => 'semanal'];
        $this->post('/gestion/horario/turnos', $datos)->assertSessionHasErrors(['cruces_origen', 'firma_origen']);
        $this->assertSame('20:00:00', $turno->refresh()->hora_apertura);
        $this->post('/gestion/horario/turnos', $datos + ['confirmacion_origen' => session('errors')->first('firma_origen')])
            ->assertSessionHasNoErrors();
        $this->assertSame(['19:00:00', '23:00:00'], [$turno->refresh()->hora_apertura, $turno->hora_cierre]);
        $this->assertSame(1, Horario::whereDate('dia', $dia)->count());
    }

    /**
     * Fecha pasada, cierre antes de la apertura y solape con otro turno del día.
     *
     * @return void
     */
    public function test_horas_no_validas(): void
    {
        $dia = $this->dentroDe(4);
        $this->turno($dia, 1, '13:00', '16:00');

        $this->post('/gestion/horario/turnos', ['dia' => $this->dentroDe(-1), 'hora_apertura' => '13:00', 'hora_cierre' => '16:00'])
            ->assertSessionHasErrors(['dia' => 'No se pueden abrir turnos en una fecha que ya ha pasado.']);

        $this->post('/gestion/horario/turnos', ['dia' => $dia, 'hora_apertura' => '23:00', 'hora_cierre' => '01:00'])
            ->assertSessionHasNoErrors();

        $this->post('/gestion/horario/turnos', ['dia' => $dia, 'hora_apertura' => '15:30', 'hora_cierre' => '18:00'])
            ->assertSessionHasErrors(['hora_apertura' => 'Se solapa con el turno 1 del '.Carbon::parse($dia)->format('d/m/Y').' (13:00 a 16:00).']);

        // empezar justo cuando acaba el otro no es un solape
        $this->post('/gestion/horario/turnos', ['dia' => $dia, 'hora_apertura' => '16:00', 'hora_cierre' => '18:00'])
            ->assertSessionHasNoErrors();
    }

    /**
     * Al editar cambian las horas; un solape con otro turno del día se rechaza.
     *
     * @return void
     */
    public function test_editar_las_horas(): void
    {
        $dia = $this->dentroDe(5);
        $comida = $this->turno($dia, 1, '13:00', '16:00');
        $this->turno($dia, 2, '20:00', '23:30');

        $this->put("/gestion/horario/turnos/{$comida->id}", ['hora_apertura' => '12:30', 'hora_cierre' => '16:30'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['12:30:00', '16:30:00'], [$comida->refresh()->hora_apertura, $comida->hora_cierre]);

        $this->put("/gestion/horario/turnos/{$comida->id}", ['hora_apertura' => '12:30', 'hora_cierre' => '21:00'])
            ->assertSessionHasErrors(['hora_apertura' => 'Se solapa con el turno 2 del '.Carbon::parse($dia)->format('d/m/Y').' (20:00 a 23:30).']);
    }

    /**
     * Un turno sin pedidos se borra; con pedidos, no.
     *
     * @return void
     */
    public function test_borrar_un_turno(): void
    {
        $vacio = $this->turno($this->dentroDe(6), 1, '20:00', '23:30');
        $conPedido = $this->turno($this->dentroDe(7), 1, '20:00', '23:30');
        $this->pedidoAceptado($conPedido, '21:00');

        $this->delete("/gestion/horario/turnos/{$vacio->id}")->assertSessionHas('estado');
        $this->assertModelMissing($vacio);

        $this->delete("/gestion/horario/turnos/{$conPedido->id}")
            ->assertSessionHas('pedidos_horario', $conPedido->pedidos()->pluck('codigo')->all());
        $this->assertModelExists($conPedido);
    }

    /**
     * La baja semanal conserva las otras jornadas y sigue vigente al recalcular el calendario.
     *
     * @return void
     */
    public function test_borrar_la_misma_franja_cada_semana(): void
    {
        $fecha = today()->addDays(3);
        $datos = ['dia' => $fecha->toDateString(), 'hora_apertura' => '20:00', 'hora_cierre' => '01:00', 'alcance' => 'diario'];
        $this->post('/gestion/horario/turnos', $datos)->assertSessionHasNoErrors();
        $turno = Horario::whereDate('dia', $fecha)->sole();
        $pagina = today()->toDateString();
        $this->delete(route('gestion.horario.turnos.borrar', $turno), ['alcance' => 'semanal', 'desde_calendario' => $pagina])
            ->assertRedirect(route('gestion.horario', ['desde' => $pagina]));
        $this->get(route('gestion.horario', ['desde' => $fecha->copy()->addWeek()->toDateString()]))->assertOk();
        $this->assertDatabaseMissing('horarios', ['dia' => $fecha->copy()->addWeek()->toDateString()], 'gestion');
        $this->assertDatabaseHas('horarios', ['dia' => $fecha->copy()->addDay()->toDateString()], 'gestion');
    }

    /**
     * La repetición avisa también cuando alcanza una fecha con turnos añadidos a mano.
     *
     * @return void
     */
    public function test_la_repeticion_detecta_fechas_manuales(): void
    {
        $fecha = today()->addDays(3);
        $siguiente = $fecha->copy()->addWeek()->toDateString();
        $this->turno($siguiente, 1, '12:00', '14:00');
        HorarioHabitual::excepcion($siguiente);
        $datos = ['dia' => $fecha->toDateString(), 'hora_apertura' => '13:00', 'hora_cierre' => '15:00', 'alcance' => 'semanal'];
        $this->post('/gestion/horario/turnos', $datos)->assertSessionHasErrors(['cruces_horario', 'firma_horario']);
        $this->assertContains($siguiente, session('errors')->get('cruces_horario'));
        $this->post('/gestion/horario/turnos', $datos + ['confirmacion_horario' => session('errors')->first('firma_horario')])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('horarios', ['dia' => $siguiente, 'hora_apertura' => '12:00:00', 'hora_cierre' => '15:00:00'], 'gestion');
    }

    /**
     * La ampliación de madrugada conserva los días a los que pertenecen las recogidas.
     *
     * @return void
     */
    public function test_la_repeticion_avisa_de_cruces_entre_jornadas(): void
    {
        $fecha = today()->addDays(3);
        $madrugada = $fecha->copy()->addWeek();
        $amanecer = $madrugada->copy()->addDay();
        $existente = $this->turno($amanecer->toDateString(), 1, '00:30', '02:00');
        $this->post('/gestion/horario/turnos', [
            'dia' => $fecha->toDateString(), 'hora_apertura' => '20:00', 'hora_cierre' => '01:00', 'alcance' => 'semanal',
        ])->assertSessionHasErrors(['cruces_madrugada']);
        $this->assertSame([$madrugada->toDateString(), $amanecer->toDateString()], session('errors')->get('cruces_madrugada'));
        $this->assertModelExists($existente);
        $this->assertDatabaseMissing('horarios', ['dia' => $fecha->toDateString()], 'gestion');
    }

    /**
     * Con un pedido aceptado para las 21:00, las horas pueden cambiar si lo
     * siguen incluyendo, y no si lo dejan fuera.
     *
     * @return void
     */
    public function test_las_horas_nuevas_tienen_que_incluir_las_recogidas(): void
    {
        $turno = $this->turno($this->dentroDe(8), 1, '20:00', '23:30');
        $codigo = $this->pedidoAceptado($turno, '21:00');

        $this->put("/gestion/horario/turnos/{$turno->id}", ['hora_apertura' => '19:30', 'hora_cierre' => '22:00'])
            ->assertSessionHasNoErrors();

        $this->put("/gestion/horario/turnos/{$turno->id}", ['hora_apertura' => '21:30', 'hora_cierre' => '23:30'])
            ->assertSessionHasErrors(['hora_cierre' => "El pedido {$codigo} se recoge a las 21:00, fuera de esas horas. "
                .'Cambia antes su hora de recogida o deja un horario que la incluya.']);

        $this->assertSame('19:30:00', $turno->refresh()->hora_apertura);
    }
}
