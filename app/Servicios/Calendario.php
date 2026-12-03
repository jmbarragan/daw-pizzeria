<?php

/**
 * Cuándo está abierta la pizzería, según el calendario de turnos (RF-02).
 */

namespace App\Servicios;

use App\Models\Horario;
use Carbon\Carbon as Fecha;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Responde a cuatro preguntas que se hacen en varias pantallas: si está
 * abierto ahora, cuándo abre la próxima vez, qué fecha prevista lleva un
 * pedido que se haga ahora y qué turnos hay en los próximos días. Todo va en
 * la hora de Europe/Madrid (config/app.php) y con la conexión que esté en
 * uso, «web» en la zona pública.
 *
 * Cada método recibe opcionalmente el momento que se consulta; si no, usa el
 * actual. Así las pruebas pueden preguntar por cualquier hora sin mover el reloj.
 */
class Calendario
{
    /**
     * Turno abierto en este momento, si lo hay.
     *
     * @param  Carbon|null  $ahora  momento consultado; por defecto, ahora
     * @return Horario|null
     */
    public function turnoAbierto(?Carbon $ahora = null): ?Horario
    {
        $ahora ??= now();

        return Horario::where('inicio_real', '<=', $ahora)
            ->where('fin_real', '>', $ahora)
            ->first();
    }

    /**
     * Próximo turno que todavía no ha empezado: más tarde hoy o en otra fecha.
     *
     * @param  Carbon|null  $ahora  momento consultado; por defecto, ahora
     * @return Horario|null null si el calendario no tiene más aperturas
     */
    public function siguienteApertura(?Carbon $ahora = null): ?Horario
    {
        $ahora ??= now();

        return $this->desde($ahora, 'hora_apertura')->first();
    }

    /**
     * Fecha prevista de un pedido hecho ahora: hoy si queda un
     * turno por terminar y, si no, el primer día con turno.
     *
     * @param  Carbon|null  $ahora  momento consultado; por defecto, ahora
     * @return Fecha|null null si no hay ninguna apertura prevista
     */
    public function fechaPrevista(?Carbon $ahora = null): ?Fecha
    {
        $ahora ??= now();

        foreach (Horario::where('fin_real', '>', $ahora)->orderBy('inicio_real')->cursor() as $turno) {
            if ($this->franjas($turno->dia, $ahora) !== []) {
                return $turno->dia;
            }
        }

        return null;
    }

    /**
     * Primer día civil que el cliente puede elegir, incluida la madrugada de un turno anterior.
     *
     * @param  Fecha|null  $jornada  fecha de apertura del servicio
     * @return Carbon|null
     */
    public function primeraRecogida(?Fecha $jornada): ?Carbon
    {
        if ($jornada) {
            foreach ($this->franjas($jornada) as $hora => $turno) {
                return Carbon::parse($turno->fechaDeRecogida($hora));
            }
        }

        return null;
    }

    /**
     * Turnos de los próximos días, de hoy en adelante, con una entrada por
     * fecha aunque esté vacía (cerrado).
     *
     * @param  int  $dias  cuántos días se enseñan
     * @param  Carbon|null  $ahora  momento consultado; por defecto, ahora
     * @return Collection<string, Collection<int, Horario>> fecha Y-m-d => turnos de ese día
     */
    public function proximosDias(int $dias = 7, ?Carbon $ahora = null): Collection
    {
        $hoy = ($ahora ?? now())->copy()->startOfDay();

        $turnos = Horario::whereBetween('dia', [$hoy->toDateString(), $hoy->copy()->addDays($dias - 1)->toDateString()])
            ->orderBy('dia')->orderBy('hora_apertura')
            ->get();

        $porDia = [];
        for ($n = 0; $n < $dias; $n++) {
            $fecha = $hoy->copy()->addDays($n)->toDateString();
            $porDia[$fecha] = $turnos->filter(fn (Horario $turno) => $turno->dia->toDateString() === $fecha)->values()->toBase();
        }

        return collect($porDia);
    }

    /**
     * Horas de recogida que se pueden ofrecer un día: de 15 en 15 minutos
     * desde la apertura de cada turno y antes de su cierre, solo las que aún
     * no han pasado.
     *
     * @param  CarbonInterface  $dia  fecha prevista del pedido
     * @param  Carbon|null  $ahora  momento consultado; por defecto, ahora
     * @return array<string, Horario> hora HH:MM => turno al que pertenece
     */
    public function franjas(CarbonInterface $dia, ?Carbon $ahora = null): array
    {
        $ahora ??= now();
        $franjas = [];

        foreach (Horario::whereDate('dia', $dia->toDateString())->orderBy('hora_apertura')->get() as $turno) {
            $hora = Carbon::parse($turno->inicio_real);
            $cierre = Carbon::parse($turno->fin_real);

            for (; $hora->lt($cierre); $hora->addMinutes(15)) {
                if ($hora->gt($ahora)) {
                    $franjas[$hora->format('H:i')] = $turno;
                }
            }
        }

        return $franjas;
    }

    /**
     * Turnos de hoy cuya hora indicada aún no ha pasado y los de las fechas
     * siguientes, en orden.
     *
     * @param  Carbon  $ahora  momento consultado
     * @param  string  $columna  hora_apertura (que no ha empezado) u hora_cierre (que no ha terminado)
     * @return Builder<Horario>
     */
    private function desde(Carbon $ahora, string $columna): Builder
    {
        $hoy = $ahora->toDateString();

        return Horario::where(fn (Builder $consulta) => $consulta
            ->whereDate('dia', '>', $hoy)
            ->orWhere(fn (Builder $deHoy) => $deHoy->whereDate('dia', $hoy)->where($columna, '>', $ahora->format('H:i:s'))))
            ->orderBy('dia')
            ->orderBy('hora_apertura');
    }
}
