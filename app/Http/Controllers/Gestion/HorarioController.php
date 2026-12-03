<?php

/**
 * Calendario de apertura por fechas (RF-19, CU-16, pantalla G-07).
 */

namespace App\Http\Controllers\Gestion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gestion\TurnoRequest;
use App\Models\Horario;
use App\Models\Pedido;
use App\Servicios\HorarioHabitual;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Se ven 14 días seguidos; una fecha sin turnos está cerrada, como un lunes o
 * un festivo, y dos turnos el mismo día forman un turno partido. Un turno con
 * pedidos no se borra: el sistema explica el motivo.
 */
class HorarioController extends Controller
{
    /**
     * Días que enseña cada página del calendario.
     *
     * @var int
     */
    private const DIAS_POR_PAGINA = 14;

    /**
     * Código de MySQL de los errores que lanza un disparador con SIGNAL.
     *
     * @var int
     */
    private const AVISO_DE_DISPARADOR = 1644;

    /**
     * Calendario desde la fecha pedida (o hoy) con los turnos de cada día.
     *
     * @param  Request  $peticion  petición con «desde» opcional, en formato Y-m-d
     * @return View
     */
    public function calendario(Request $peticion): View
    {
        $desde = $this->fecha($peticion->query('desde')) ?? today();
        $hasta = $desde->copy()->addDays(self::DIAS_POR_PAGINA - 1);
        if ($peticion->user('personal')->esAdministrador() && $hasta->gte(today())) {
            app(HorarioHabitual::class)->aplicar($desde->lt(today()) ? today() : $desde, $hasta);
        }

        $turnos = Horario::with(['pedidos' => fn ($pedidos) => $pedidos->orderBy('hora_recogida')->with('lineas')])
            ->whereBetween('dia', [$desde->toDateString(), $hasta->toDateString()])
            ->orderBy('dia')->orderBy('hora_apertura')
            ->get()
            ->groupBy(fn (Horario $turno) => $turno->dia->toDateString());

        $dias = collect(range(0, self::DIAS_POR_PAGINA - 1))->map(fn (int $n) => $desde->copy()->addDays($n));

        return view('gestion.horario.calendario', compact('desde', 'hasta', 'dias', 'turnos'));
    }

    /**
     * Formulario de alta, con la fecha del día en que se ha pulsado «Añadir turno».
     *
     * @param  Request  $peticion  petición con «dia» opcional
     * @return View
     */
    public function nuevo(Request $peticion): View
    {
        $dia = $this->fecha($peticion->query('dia')) ?? today();

        return view('gestion.horario.turno', ['turno' => new Horario(['dia' => $dia])]);
    }

    /**
     * Toma el horario ya preparado en la fecha de inicio, incluidos turnos partidos y cierres.
     *
     * @param  Request  $peticion  fecha de inicio y frecuencia elegidas
     * @param  HorarioHabitual  $habitual  aplica la temporada respetando las excepciones
     * @return RedirectResponse
     *
     * @throws ValidationException si hay recogidas pendientes de resolver
     * @throws QueryException si falla la escritura de los turnos
     */
    public function repetir(Request $peticion, HorarioHabitual $habitual): RedirectResponse
    {
        $datos = $peticion->validate(['desde' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'], 'alcance' => 'required|in:semanal,diario']);
        try {
            $habitual->definir(Carbon::parse($datos['desde']), $datos['alcance'] === 'semanal', $peticion->input('confirmacion_horario'));
        } catch (QueryException $error) {
            if (($error->errorInfo[1] ?? null) !== self::AVISO_DE_DISPARADOR) {
                throw $error;
            }

            return back()->withErrors(['desde' => 'El horario habitual se solapa con un turno de madrugada. Revisa las dos fechas.']);
        }

        return $this->alCalendario($datos['desde'], 'Horario habitual guardado desde la fecha elegida.');
    }

    /**
     * Guarda un turno nuevo con el siguiente número libre de su fecha.
     *
     * @param  TurnoRequest  $peticion  datos validados
     * @return RedirectResponse
     */
    public function guardar(TurnoRequest $peticion): RedirectResponse
    {
        $dia = $peticion->dia();
        $pagina = $this->fecha($peticion->input('desde_calendario'))?->toDateString() ?? $dia;
        $numero = (int) Horario::whereDate('dia', $dia)->max('turno') + 1;

        $numero = $this->guardarTurno(new Horario(['dia' => $dia, 'turno' => $numero]), $peticion);

        if ($peticion->repetir()) {
            return $this->alCalendario($pagina, 'Turno añadido y horario habitual guardado desde esa fecha.');
        }

        return $this->alCalendario($pagina, "Turno {$numero} del ".Carbon::parse($dia)->format('d/m/Y').' añadido.');
    }

    /**
     * Formulario de modificación: solo las horas.
     *
     * @param  Horario  $turno  turno de la dirección
     * @return View
     */
    public function editar(Horario $turno): View
    {
        return view('gestion.horario.turno', ['turno' => $turno]);
    }

    /**
     * Guarda las horas nuevas de un turno.
     *
     * @param  TurnoRequest  $peticion  datos validados
     * @param  Horario  $turno  turno de la dirección
     * @return RedirectResponse
     */
    public function actualizar(TurnoRequest $peticion, Horario $turno): RedirectResponse
    {
        $numero = $this->guardarTurno($turno, $peticion);
        $pagina = $this->fecha($peticion->input('desde_calendario'))?->toDateString() ?? $peticion->dia();

        if ($peticion->repetir()) {
            return $this->alCalendario($pagina, 'Turno actualizado y horario habitual guardado desde esa fecha.');
        }

        return $this->alCalendario($pagina,
            "Turno {$numero} del {$turno->dia->format('d/m/Y')} guardado.");
    }

    /**
     * Elimina la franja del alcance elegido y conserva la página del calendario.
     *
     * @param  Request  $peticion  alcance y fecha de la página en que se abrió el diálogo
     * @param  Horario  $turno  franja que se quiere retirar
     * @param  HorarioHabitual  $habitual  comprueba las recogidas antes de borrar
     * @return RedirectResponse calendario con el resultado o los pedidos afectados
     */
    public function borrar(Request $peticion, Horario $turno, HorarioHabitual $habitual): RedirectResponse
    {
        $datos = $peticion->validate(['alcance' => ['sometimes', 'required', 'in:fecha,semanal,diario']]);
        $desde = $this->fecha($peticion->input('desde_calendario')) ?? $turno->dia;
        try {
            $habitual->retirar($turno, $datos['alcance'] ?? 'fecha');
        } catch (ValidationException $error) {
            $codigos = $error->errors()['pedidos_horario'] ?? null;
            if ($codigos === null) {
                throw $error;
            }

            return redirect()->route('gestion.horario', ['desde' => $desde->toDateString()])
                ->with('pedidos_horario', $codigos);
        }

        return $this->alCalendario($desde->toDateString(), 'Horario actualizado.');
    }

    /**
     * Guarda las horas del formulario. Si el disparador de solapes lo rechaza
     * (otro turno guardado a la vez), devuelve el mismo error que la validación.
     *
     * @param  Horario  $turno  turno nuevo o existente
     * @param  TurnoRequest  $peticion  datos validados
     * @return int posición cronológica del turno guardado
     *
     * @throws ValidationException si el disparador encuentra un solape
     * @throws QueryException si MySQL falla por otra causa
     */
    private function guardarTurno(Horario $turno, TurnoRequest $peticion): int
    {
        try {
            return DB::transaction(function () use ($turno, $peticion) {
                $turno = clone $turno;
                Horario::whereDate('dia', $peticion->dia())->lockForUpdate()->get(['id']);
                $peticion->validateResolved();
                if (! $turno->exists) {
                    $turno->turno = (int) Horario::whereDate('dia', $peticion->dia())->max('turno') + 1;
                }
                $turno->hora_apertura = $peticion->input('hora_apertura');
                $turno->hora_cierre = $peticion->input('hora_cierre');
                if ($peticion->filled('confirmacion_origen')) {
                    $turno = $this->ampliar($turno, $peticion);
                }
                $turno->save();
                $dia = $turno->dia;
                HorarioHabitual::excepcion($dia->toDateString());
                Horario::renumerar($dia->toDateString());
                if ($peticion->repetir()) {
                    app(HorarioHabitual::class)->definir(Carbon::parse($dia->toDateString()), $peticion->input('alcance') === 'semanal', $peticion->input('confirmacion_horario'));
                }

                return $turno->refresh()->turno;
            }, 3);
        } catch (QueryException $error) {
            if (($error->errorInfo[1] ?? null) !== self::AVISO_DE_DISPARADOR) {
                throw $error;
            }

            throw ValidationException::withMessages(['hora_apertura' => 'El horario se solapa con otro turno. Revisa también los turnos de madrugada.']);
        }
    }

    /**
     * Aplica la unión confirmada en la fecha de origen.
     *
     * @param  Horario  $propuesto  intervalo solicitado en el formulario
     * @param  TurnoRequest  $peticion  horario que se amplía con los turnos existentes
     * @return Horario turno que conservará el intervalo combinado
     *
     * @throws ValidationException si el cruce debe resolverse antes de guardar
     */
    private function ampliar(Horario $propuesto, TurnoRequest $peticion): Horario
    {
        $solapes = $peticion->solapes();
        if ($solapes->isEmpty()) {
            return $propuesto;
        }
        $fecha = $peticion->dia();
        $inicio = min($fecha.' '.$propuesto->hora_apertura.':00', $solapes->min('inicio_real'));
        $fin = max($propuesto->fechaDeRecogida(substr($propuesto->hora_cierre, 0, 5)), $solapes->max('fin_real'));
        if (Carbon::parse($inicio)->addDay()->lte(Carbon::parse($fin))) {
            throw ValidationException::withMessages(['hora_cierre' => 'Un turno debe durar menos de 24 horas.']);
        }
        $destino = $propuesto->exists ? $propuesto : $solapes->firstOrFail();
        $otros = $solapes->reject(fn (Horario $anterior) => $anterior->is($destino));
        $codigos = Pedido::whereIn('horario_id', $otros->modelKeys())->pluck('codigo');
        if ($codigos->isNotEmpty()) {
            throw ValidationException::withMessages(['pedidos_horario' => $codigos->all()]);
        }
        foreach ($otros as $anterior) {
            $anterior->delete();
        }
        $destino->hora_apertura = substr($inicio, 11, 5);
        $destino->hora_cierre = substr($fin, 11, 5);

        return $destino;
    }

    /**
     * Vuelve al calendario en la página que muestra la fecha, con un aviso.
     *
     * @param  string  $dia  fecha en formato Y-m-d
     * @param  string  $aviso  texto del aviso de resultado
     * @return RedirectResponse
     */
    private function alCalendario(string $dia, string $aviso): RedirectResponse
    {
        return redirect()->route('gestion.horario', ['desde' => $dia])->with('estado', $aviso);
    }

    /**
     * Convierte el texto de la dirección en una fecha, o null si no es válido.
     *
     * @param  mixed  $texto  valor de la dirección
     * @return Carbon|null
     */
    private function fecha(mixed $texto): ?Carbon
    {
        if (! is_string($texto) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $texto)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('!Y-m-d', $texto) ?: null;
        } catch (\InvalidArgumentException) {
            return null;
        }
    }
}
