<?php

/**
 * Modelo del calendario de apertura (tabla horarios).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un turno de apertura de una fecha concreta (RF-19). Dos turnos el mismo día
 * forman un turno partido y una fecha sin turnos está cerrada. Que no se
 * solapen lo garantiza un disparador de la base de datos.
 *
 * @property-read string $inicio_real Fecha y hora de apertura calculadas por MySQL.
 * @property-read string $fin_real Fecha y hora de cierre calculadas por MySQL.
 */
class Horario extends Model
{
    /**
     * Renumera por apertura sin modificar los identificadores de las recogidas.
     * La fecha debe estar dentro de una transacción de escritura.
     *
     * @param  string  $fecha  fecha de apertura en formato Y-m-d
     * @return void
     */
    public static function renumerar(string $fecha): void
    {
        $consulta = self::whereDate('dia', $fecha);
        $turnos = $consulta->orderBy('hora_apertura')->lockForUpdate()->get(['id', 'turno']);
        $numeros = $turnos->pluck('turno')->all();
        if ($numeros === range(1, count($numeros)) || $numeros === []) {
            return;
        }
        $consulta->reorder()->increment('turno', max($numeros) + 1);
        foreach ($turnos as $posicion => $turno) {
            self::whereKey($turno->id)->update(['turno' => $posicion + 1]);
        }
    }

    /**
     * Un turno por fila: el calendario de apertura.
     *
     * @var string
     */
    protected $table = 'horarios';

    /**
     * El calendario no guarda fechas de alta ni de cambio.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Campos del formulario de horario (G-07).
     *
     * @var list<string>
     */
    protected $fillable = ['dia', 'turno', 'hora_apertura', 'hora_cierre'];

    /**
     * Conversiones de tipo; las horas se quedan como texto «HH:MM:SS».
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['dia' => 'date', 'turno' => 'integer'];
    }

    /**
     * Pedidos con la recogida en este turno.
     *
     * @return HasMany<Pedido, $this>
     */
    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }

    /**
     * Fecha civil de una recogida, incluso cuando el turno acaba de madrugada.
     *
     * @param  string  $hora  Franja elegida en formato HH:MM.
     * @return string Fecha y hora de recogida para MySQL.
     */
    public function fechaDeRecogida(string $hora): string
    {
        $dia = $this->dia->copy();
        if ($hora < substr($this->hora_apertura, 0, 5)) {
            $dia->addDay();
        }

        return $dia->toDateString().' '.$hora.':00';
    }

    /**
     * Indica si unas horas pisan las de este turno. Que una empiece justo
     * cuando acaba la otra no es pisarse: 13:00–16:00 y 16:00–18:00 conviven.
     * Es la misma condición que comprueba el disparador de la base de datos.
     *
     * @param  string  $apertura  hora HH:MM o HH:MM:SS
     * @param  string  $cierre  hora HH:MM o HH:MM:SS
     * @return bool
     */
    public function seSolapaCon(string $apertura, string $cierre): bool
    {
        $propia = [substr($this->hora_apertura, 0, 5), substr($this->hora_cierre, 0, 5)];

        return substr($apertura, 0, 5) < $propia[1] && substr($cierre, 0, 5) > $propia[0];
    }
}
