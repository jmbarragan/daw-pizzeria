<?php

/**
 * Validación del formulario de turnos del horario (RF-19, pantalla G-07).
 */

namespace App\Http\Requests\Gestion;

use App\Models\Horario;
use App\Models\Pedido;
use App\Validacion\ReglasDeDatos;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

/**
 * Un turno es una fecha con su hora de apertura y de cierre. En el alta se
 * elige la fecha, que no puede haber pasado; al editar solo cambian las horas,
 * porque mover un turno de día cambiaría la recogida de sus pedidos.
 *
 * Antes de guardar se comprueban dos cosas que, si no, acabarían en un error
 * de MySQL: que no se solape con otro turno del mismo día (el disparador lo
 * impide igualmente) y que los pedidos en curso del turno sigan cabiendo en
 * las horas nuevas.
 */
class TurnoRequest extends FormRequest
{
    /**
     * La ruta comprueba el rol antes de validar las horas.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Fecha (solo en el alta) y horas en formato HH:MM, con el cierre después de la apertura.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $reglas = [
            'hora_apertura' => ['required', ...ReglasDeDatos::hora()],
            'hora_cierre' => ['required', ...ReglasDeDatos::hora(), 'different:hora_apertura'],
            'alcance' => ['sometimes', 'required', 'in:fecha,semanal,diario'],
            'confirmacion_horario' => ['nullable', 'string', 'size:64'],
            'confirmacion_origen' => ['nullable', 'string', 'size:64'],
        ];

        if (! $this->turno() instanceof Horario) {
            $reglas['dia'] = ['required', 'date_format:Y-m-d', 'after_or_equal:today'];
        }

        return $reglas;
    }

    /**
     * Comprobaciones que necesitan la base de datos: solapes y pedidos del turno.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validador) {
            if ($validador->errors()->isNotEmpty()) {
                return;
            }

            $this->comprobarSolapes($validador);
            $this->comprobarPedidos($validador);
            if ($this->repetir() && $this->dia() < today()->toDateString()) {
                $validador->errors()->add('alcance', 'El horario habitual debe empezar hoy o en una fecha futura.');
            }
        }];
    }

    /**
     * Mensajes con las palabras de la pantalla.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dia.after_or_equal' => 'No se pueden abrir turnos en una fecha que ya ha pasado.',
            'hora_cierre.different' => 'El cierre y la apertura deben ser distintos.',
            '*.date_format' => 'Escribe la hora como HH:MM, por ejemplo 20:30.',
            'dia.date_format' => 'Elige una fecha del calendario.',
        ];
    }

    /**
     * Nombres de los campos en los demás mensajes.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['dia' => 'fecha', 'hora_apertura' => 'apertura', 'hora_cierre' => 'cierre'];
    }

    /**
     * Turno que se está editando, o null en el alta.
     *
     * @return Horario|null
     */
    public function turno(): ?Horario
    {
        $turno = $this->route('turno');

        return $turno instanceof Horario ? $turno : null;
    }

    /**
     * Fecha del turno: la del formulario en el alta y la suya al editar.
     *
     * @return string fecha en formato Y-m-d
     */
    public function dia(): string
    {
        return $this->turno()?->dia->toDateString() ?? (string) $this->input('dia');
    }

    /**
     * Indica si el turno también servirá para establecer el horario habitual.
     *
     * @return bool verdadero si se ha elegido una frecuencia
     */
    public function repetir(): bool
    {
        return in_array($this->input('alcance'), ['semanal', 'diario'], true);
    }

    /**
     * Si las horas pisan otro turno de la misma fecha, lo dice junto a la apertura.
     *
     * @param  Validator  $validador  validador del formulario
     * @return void
     */
    private function comprobarSolapes(Validator $validador): void
    {
        $solapes = $this->solapes();
        $otro = $solapes->first();
        if ($otro === null) {
            return;
        }
        if ($this->repetir()) {
            $fechas = $solapes->map(fn (Horario $turno) => $turno->dia->toDateString())->unique();
            if ($fechas->count() !== 1 || $fechas->first() !== $this->dia()) {
                foreach ($fechas->push($this->dia())->unique()->sort() as $fecha) {
                    $validador->errors()->add('cruces_madrugada', $fecha);
                }

                return;
            }
            $firma = hash('sha256', serialize([$this->dia(), $this->turno()?->id, $this->input('hora_apertura'),
                $this->input('hora_cierre'), $this->input('alcance'), $solapes->pluck('fin_real', 'inicio_real')->all()]));
            if ($this->input('confirmacion_origen') !== $firma) {
                $validador->errors()->add('cruces_origen', $this->dia());
                $validador->errors()->add('firma_origen', $firma);
            }

            return;
        }
        $validador->errors()->add('hora_apertura', sprintf(
            'Se solapa con el turno %d del %s (%s a %s).',
            $otro->turno, $otro->dia->format('d/m/Y'), substr($otro->hora_apertura, 0, 5), substr($otro->hora_cierre, 0, 5)
        ));
    }

    /**
     * Busca los intervalos que se cruzan con la propuesta, incluida la madrugada.
     *
     * @return Collection<int, Horario> turnos que intersectan el intervalo
     */
    public function solapes(): Collection
    {
        $apertura = $this->input('hora_apertura');
        $cierre = $this->input('hora_cierre');

        $inicio = Carbon::parse($this->dia().' '.$apertura);
        $fin = $inicio->copy()->setTimeFromTimeString($cierre);
        if ($cierre < $apertura) {
            $fin->addDay();
        }

        return Horario::where('inicio_real', '<', $fin)->where('fin_real', '>', $inicio)
            ->when($this->turno(), fn ($consulta, Horario $turno) => $consulta->whereKeyNot($turno->id))
            ->orderBy('inicio_real')->get();
    }

    /**
     * Al editar, cada pedido aceptado o listo para recoger tiene que seguir
     * dentro de las horas nuevas.
     *
     * @param  Validator  $validador  validador del formulario
     * @return void
     */
    private function comprobarPedidos(Validator $validador): void
    {
        $turno = $this->turno();
        if (! $turno) {
            return;
        }

        $inicio = $turno->dia->copy()->setTimeFromTimeString($this->input('hora_apertura'));
        $fin = $turno->dia->copy()->setTimeFromTimeString($this->input('hora_cierre'));
        if ($fin->lt($inicio)) {
            $fin->addDay();
        }
        $fuera = $turno->pedidos()
            ->whereIn('estado', ['aceptado', 'listo'])
            ->where(fn ($consulta) => $consulta
                ->where('hora_recogida', '<', $inicio)
                ->orWhere('hora_recogida', '>=', $fin))
            ->orderBy('hora_recogida')
            ->get();

        $primero = $fuera->first();
        if ($primero !== null) {
            $this->session()->flash('recogidas_afectadas', $fuera->map(fn (Pedido $pedido) => [
                'codigo' => $pedido->codigo, 'hora' => $pedido->hora_recogida->format('d/m/Y H:i'),
            ])->all());
            $validador->errors()->add('hora_cierre', sprintf(
                'El pedido %s se recoge a las %s, fuera de esas horas. Cambia antes su hora de recogida o deja un horario que la incluya.',
                $primero->codigo, $primero->hora_recogida->format('H:i')
            ));
        }
    }
}
