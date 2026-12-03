<?php

/** Aplicación del horario habitual y de sus excepciones por fecha. */

namespace App\Servicios;

use App\Models\Horario;
use App\Models\Pedido;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Convierte las reglas de temporada en turnos concretos, con una clave estable para cada recogida. */
class HorarioHabitual
{
    /**
     * Reserva una fecha para los turnos elegidos a mano.
     *
     * @param  string  $fecha  día con horario propio
     * @return void
     */
    public static function excepcion(string $fecha): void
    {
        DB::table('excepciones_horario')->insertOrIgnore(['dia' => $fecha]);
    }

    /**
     * Usa los turnos de una fecha como plantilla de todos los días o de ese día de la semana.
     *
     * @param  Carbon  $desde  primera fecha de vigencia
     * @param  bool  $semanal  repetir solo el mismo día de la semana
     * @param  string|null  $confirmacion  huella del cruce que se mostró al administrador
     * @return void
     *
     * @throws ValidationException si la temporada dejaría pedidos sin turno
     */
    public function definir(Carbon $desde, bool $semanal, ?string $confirmacion = null): void
    {
        DB::transaction(function () use ($desde, $semanal, $confirmacion) {
            $turnos = Horario::whereDate('dia', $desde)->orderBy('hora_apertura')->lockForUpdate()
                ->get(['hora_apertura', 'hora_cierre'])->toArray();
            $hasta = $desde->copy()->addDays(56);
            $fechas = [];
            for ($dia = $desde->copy(); $dia->lte($hasta); $dia->addDay()) {
                $fechas[] = $dia->copy();
            }
            foreach (Horario::where('dia', '>', $hasta->toDateString())->distinct()->orderBy('dia')->pluck('dia') as $fecha) {
                $fechas[] = Carbon::parse($fecha);
            }
            $manuales = $this->prepararFechasManuales($desde, $semanal, $turnos);
            $antes = $this->cruces($fechas);
            DB::table('horarios_habituales')->updateOrInsert(
                ['desde' => $desde->toDateString(), 'dia_semana' => $semanal ? $desde->dayOfWeekIso : 0],
                ['turnos' => json_encode($turnos, JSON_THROW_ON_ERROR)]
            );
            $plantillas = $this->plantillas($fechas);
            foreach ($manuales as $fecha => $horario) {
                $plantillas[$fecha] = $horario['turnos'];
            }
            $this->comprobarMadrugadas($plantillas);
            $cruces = array_filter($this->cruces($fechas), fn ($reglas, $fecha) => ($antes[$fecha] ?? null) !== $reglas, ARRAY_FILTER_USE_BOTH);
            foreach ($manuales as $fecha => $horario) {
                if ($horario['cruce']) {
                    $cruces[$fecha] = $horario;
                }
            }
            ksort($cruces);
            $firma = hash('sha256', serialize([$desde->toDateString(), $semanal, $turnos, $cruces]));
            if ($cruces && $confirmacion !== $firma) {
                throw ValidationException::withMessages([
                    'cruces_horario' => array_keys($cruces),
                    'firma_horario' => [$firma],
                ]);
            }
            foreach (array_keys($manuales) as $fecha) {
                self::excepcion($fecha);
            }
            foreach ($plantillas as $fecha => $plantilla) {
                $this->ajustar($fecha, $plantilla);
            }
        }, 3);
    }

    /**
     * Combina la repetición con las aperturas que existían fuera de una regla habitual.
     *
     * @param  Carbon  $desde  día del formulario, que ya se ha ajustado
     * @param  bool  $semanal  solo las fechas del mismo día de la semana
     * @param  list<array{hora_apertura: string, hora_cierre: string}>  $nuevos  horario que se repite
     * @return array<string, array{turnos: list<array{hora_apertura: string, hora_cierre: string}>, cruce: bool}> vista previa por fecha
     */
    private function prepararFechasManuales(Carbon $desde, bool $semanal, array $nuevos): array
    {
        if ($nuevos === []) {
            return [];
        }
        $reglas = DB::table('horarios_habituales')->get();
        $excepciones = DB::table('excepciones_horario')->where('dia', '>', $desde->toDateString())->pluck('dia')->flip();
        $existentes = Horario::where('dia', '>', $desde->toDateString())
            ->when($semanal, fn ($consulta) => $consulta->whereRaw('WEEKDAY(dia) = ?', [$desde->dayOfWeekIso - 1]))
            ->orderBy('dia')->orderBy('hora_apertura')->lockForUpdate()->get()->groupBy(fn (Horario $turno) => $turno->dia->toDateString());
        $manuales = [];
        foreach ($existentes as $fecha => $turnos) {
            $dia = Carbon::parse($fecha);
            if (! $excepciones->has($fecha) && $reglas->contains(fn ($regla) => $regla->desde <= $fecha &&
                in_array((int) $regla->dia_semana, [0, $dia->dayOfWeekIso], true))) {
                continue;
            }
            $anteriores = $turnos->map(fn (Horario $turno) => ['hora_apertura' => $turno->hora_apertura, 'hora_cierre' => $turno->hora_cierre])->values()->all();
            $combinados = $this->combinar(json_encode($anteriores, JSON_THROW_ON_ERROR), json_encode($nuevos, JSON_THROW_ON_ERROR));
            $manuales[$fecha] = [
                'turnos' => $combinados,
                'cruce' => count($combinados) < count(array_unique([...$anteriores, ...$nuevos], SORT_REGULAR)),
            ];
        }

        return $manuales;
    }

    /**
     * Prepara los turnos comprendidos entre dos fechas.
     *
     * @param  Carbon  $desde  primera fecha de vigencia
     * @param  Carbon  $hasta  último día incluido
     * @return void
     *
     * @throws ValidationException si hay que resolver recogidas antes del cambio
     */
    public function aplicar(Carbon $desde, Carbon $hasta): void
    {
        $fechas = [];
        for ($dia = $desde->copy(); $dia->lte($hasta); $dia->addDay()) {
            $fechas[] = $dia->copy();
        }
        foreach ($this->plantillas($fechas) as $fecha => $plantilla) {
            $this->ajustar($fecha, $plantilla);
        }
    }

    /**
     * @param  list<Carbon>  $fechas  días que se van a materializar, en orden
     * @return array<string, list<array{hora_apertura: string, hora_cierre: string}>>
     */
    private function plantillas(array $fechas): array
    {
        if ($fechas === []) {
            return [];
        }
        $desde = $fechas[0];
        $hasta = $fechas[array_key_last($fechas)];
        $reglas = DB::table('horarios_habituales')->whereDate('desde', '<=', $hasta)->orderByDesc('desde')->orderByDesc('dia_semana')->get();
        if ($reglas->isEmpty()) {
            return [];
        }
        $excepciones = DB::table('excepciones_horario')->whereBetween('dia', [$desde->toDateString(), $hasta->toDateString()])->pluck('dia')->flip();
        $omisiones = DB::table('omisiones_horario')->where('desde', '<=', $hasta->toDateString())->get();
        $plantillas = [];
        foreach ($fechas as $dia) {
            $fecha = $dia->toDateString();
            if ($excepciones->has($fecha)) {
                continue;
            }
            $vigentes = $reglas->where('desde', '<=', $fecha);
            $general = $vigentes->firstWhere('dia_semana', 0);
            $semanal = $vigentes->firstWhere('dia_semana', $dia->dayOfWeekIso);
            if ($general || $semanal) {
                $plantilla = $this->combinar($general?->turnos, $semanal?->turnos);
                $plantilla = array_filter($plantilla, fn ($turno) => ! $omisiones->contains(fn ($omision) => $omision->desde <= $fecha && in_array((int) $omision->dia_semana, [0, $dia->dayOfWeekIso], true)
                    && $omision->hora_apertura === $turno['hora_apertura'] && $omision->hora_cierre === $turno['hora_cierre']));
                $plantillas[$fecha] = array_values($plantilla);
            }
        }

        return $plantillas;
    }

    /**
     * Las recogidas conservan el día al que pertenece cada turno, incluso de madrugada.
     *
     * @param  array<string, list<array{hora_apertura: string, hora_cierre: string}>>  $plantillas  horario propuesto por fecha
     */
    private function comprobarMadrugadas(array $plantillas): void
    {
        $vecinas = [];
        foreach (array_keys($plantillas) as $fecha) {
            $vecinas[] = Carbon::parse($fecha)->subDay()->toDateString();
            $vecinas[] = $fecha;
        }
        $dias = array_unique($vecinas);
        $fechas = collect($dias)->merge(collect($dias)->map(fn (string $fecha) => Carbon::parse($fecha)->addDay()->toDateString()))->unique();
        $existentes = Horario::whereIn('dia', $fechas)->orderBy('hora_apertura')
            ->get()->groupBy(fn (Horario $turno) => $turno->dia->toDateString());
        $cruces = [];
        foreach ($dias as $fecha) {
            $siguiente = Carbon::parse($fecha)->addDay()->toDateString();
            $turnos = $plantillas[$fecha] ?? $existentes->get($fecha, collect())->all();
            $primero = ($plantillas[$siguiente] ?? $existentes->get($siguiente, collect())->all())[0] ?? null;
            foreach ($turnos as $turno) {
                if ($primero && $turno['hora_cierre'] < $turno['hora_apertura'] && $turno['hora_cierre'] > $primero['hora_apertura']) {
                    $cruces[] = $fecha;
                    $cruces[] = $siguiente;
                }
            }
        }
        if ($cruces !== []) {
            throw ValidationException::withMessages(['cruces_madrugada' => array_values(array_unique($cruces))]);
        }
    }

    /**
     * Retira esa franja y comprueba todos los pedidos antes de cambiar el calendario.
     *
     * @param  Horario  $origen  turno elegido en el calendario
     * @param  string  $alcance  fecha, semanal o diario
     * @return void
     *
     * @throws ValidationException si algún pedido sigue dependiendo de las franjas
     */
    public function retirar(Horario $origen, string $alcance): void
    {
        DB::transaction(function () use ($origen, $alcance) {
            $origen = Horario::lockForUpdate()->findOrFail($origen->id);
            $desde = $origen->dia->toDateString();
            $horas = ['hora_apertura' => $origen->hora_apertura, 'hora_cierre' => $origen->hora_cierre];
            $turnos = $alcance === 'fecha' ? collect([$origen]) : Horario::where('dia', '>=', $desde)
                ->where($horas)->when($alcance === 'semanal', fn ($consulta) => $consulta->whereRaw('WEEKDAY(dia) = ?', [$origen->dia->dayOfWeekIso - 1]))
                ->orderBy('dia')->lockForUpdate()->get();

            $ids = $turnos->pluck('id');
            $codigos = Pedido::whereIn('horario_id', $ids)->pluck('codigo');
            $fechas = $turnos->map(fn (Horario $turno) => $turno->dia->toDateString())->unique();
            foreach ($fechas as $fecha) {
                if (! Horario::where('dia', $fecha)->whereNotIn('id', $ids)->where('fin_real', '>', now())->exists()) {
                    $codigos = $codigos->merge(Pedido::where('fecha_prevista', $fecha)->where('estado', 'pendiente')->pluck('codigo'));
                }
            }
            if ($codigos->isNotEmpty()) {
                throw ValidationException::withMessages(['pedidos_horario' => $codigos->unique()->values()->all()]);
            }

            if ($alcance === 'fecha') {
                self::excepcion($desde);
            } else {
                DB::table('omisiones_horario')->insertOrIgnore($horas + [
                    'desde' => $desde, 'dia_semana' => $alcance === 'semanal' ? $origen->dia->dayOfWeekIso : 0,
                ]);
            }
            Horario::whereKey($ids->all())->delete();
            foreach ($fechas as $fecha) {
                Horario::renumerar($fecha);
            }
        }, 3);
    }

    /**
     * Fechas donde el horario semanal y el general tienen intervalos distintos que se pisan.
     *
     * @param  non-empty-list<Carbon>  $fechas  reserva habitual y fechas preparadas más allá
     * @return array<string, array{string, string}> fechas y reglas que originan el cruce
     */
    private function cruces(array $fechas): array
    {
        $desde = $fechas[0];
        $hasta = $fechas[array_key_last($fechas)];
        $reglas = DB::table('horarios_habituales')->where('desde', '<=', $hasta->toDateString())->orderByDesc('desde')->get();
        $excepciones = DB::table('excepciones_horario')->whereBetween('dia', [$desde->toDateString(), $hasta->toDateString()])->pluck('dia')->flip();
        $cruces = [];
        foreach ($fechas as $dia) {
            $fecha = $dia->toDateString();
            if ($excepciones->has($fecha)) {
                continue;
            }
            $vigentes = $reglas->where('desde', '<=', $fecha);
            $general = $vigentes->firstWhere('dia_semana', 0);
            $semanal = $vigentes->firstWhere('dia_semana', $dia->dayOfWeekIso);
            if (! $general || ! $semanal) {
                continue;
            }
            $plantillas = array_unique([...json_decode($general->turnos, true, flags: JSON_THROW_ON_ERROR),
                ...json_decode($semanal->turnos, true, flags: JSON_THROW_ON_ERROR)], SORT_REGULAR);
            if ($semanal->turnos !== '[]' && count($this->combinar($general->turnos, $semanal->turnos)) < count($plantillas)) {
                $cruces[$fecha] = [$general->turnos, $semanal->turnos];
            }
        }

        return $cruces;
    }

    /**
     * Añade los turnos semanales al horario general y une los intervalos que se pisan.
     *
     * @param  string|null  $general  turnos en JSON del horario diario
     * @param  string|null  $semanal  turnos en JSON del día de la semana
     * @return list<array{hora_apertura: string, hora_cierre: string}>
     */
    private function combinar(?string $general, ?string $semanal): array
    {
        if ($semanal === '[]') {
            return [];
        }
        $turnos = [...json_decode($general ?? '[]', true, flags: JSON_THROW_ON_ERROR),
            ...json_decode($semanal ?? '[]', true, flags: JSON_THROW_ON_ERROR)];
        usort($turnos, fn ($primero, $segundo) => $primero['hora_apertura'] <=> $segundo['hora_apertura']);
        $resultado = [];
        foreach ($turnos as $turno) {
            $ultimo = array_key_last($resultado);
            if ($ultimo !== null && $turno['hora_apertura'] < $this->cierreComparable($resultado[$ultimo])) {
                $cierre = $this->cierreComparable($turno);
                if ($cierre > $this->cierreComparable($resultado[$ultimo])) {
                    if (str_starts_with($cierre, 'Z') && $turno['hora_cierre'] >= $resultado[$ultimo]['hora_apertura']) {
                        throw ValidationException::withMessages(['desde' => 'Los turnos unidos durarían 24 horas o más. Ajusta la apertura o el cierre.']);
                    }
                    $resultado[$ultimo]['hora_cierre'] = $turno['hora_cierre'];
                }
            } else {
                $resultado[] = $turno;
            }
        }

        return $resultado;
    }

    /**
     * Ordena los cierres de madrugada después de los cierres de la jornada.
     *
     * @param  array{hora_apertura: string, hora_cierre: string}  $turno  intervalo del día
     * @return string hora con un prefijo de día para compararla lexicográficamente
     */
    private function cierreComparable(array $turno): string
    {
        return $turno['hora_cierre'] < $turno['hora_apertura'] ? 'Z'.$turno['hora_cierre'] : $turno['hora_cierre'];
    }

    /**
     * Conserva las claves de los turnos que coinciden con el horario habitual.
     *
     * @param  string  $fecha  día de apertura del servicio
     * @param  list<array{hora_apertura: string, hora_cierre: string}>  $plantilla  turnos de la regla vigente
     * @return void
     *
     * @throws ValidationException si quedan pedidos asociados a un turno que desaparecería
     */
    private function ajustar(string $fecha, array $plantilla): void
    {
        DB::transaction(function () use ($fecha, $plantilla) {
            $actuales = Horario::whereDate('dia', $fecha)->orderBy('hora_apertura')->lockForUpdate()->get();
            if ($plantilla === [] && $actuales->isNotEmpty()) {
                $pendientes = Pedido::whereDate('fecha_prevista', $fecha)->where('estado', 'pendiente')->pluck('codigo');
                if ($pendientes->isNotEmpty()) {
                    throw ValidationException::withMessages(['pedidos_horario' => $pendientes->all()]);
                }
            }
            $usados = [];
            $retirar = [];
            foreach ($actuales as $turno) {
                foreach ($plantilla as $indice => $horas) {
                    if ($turno->hora_apertura === $horas['hora_apertura'] && $turno->hora_cierre === $horas['hora_cierre']) {
                        unset($plantilla[$indice]);
                        $usados[] = $turno->turno;

                        continue 2;
                    }
                }
                $retirar[] = $turno->id;
            }
            if ($retirar !== []) {
                $codigos = Pedido::whereIn('horario_id', $retirar)->pluck('codigo');
                if ($codigos->isNotEmpty()) {
                    throw ValidationException::withMessages(['pedidos_horario' => $codigos->all()]);
                }
                Horario::whereKey($retirar)->delete();
            }
            $numero = 1;
            foreach ($plantilla as $horas) {
                while (in_array($numero, $usados, true)) {
                    $numero++;
                }
                Horario::create(['dia' => $fecha, 'turno' => $numero++, ...$horas]);
            }
            Horario::renumerar($fecha);
        });
    }
}
