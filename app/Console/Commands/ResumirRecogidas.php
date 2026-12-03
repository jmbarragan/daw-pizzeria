<?php

/** Preparación del correo de incidencias antes del primer turno. */

namespace App\Console\Commands;

use App\Models\Horario;
use App\Models\Pedido;
use App\Models\Usuario;
use App\Notifications\ResumenDeRecogidas;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Envía al personal administrador las incidencias acumuladas desde el último resumen. */
class ResumirRecogidas extends Command
{
    /** @var string Orden que prepara el resumen de apertura. */
    protected $signature = 'pedidos:resumir-recogidas';

    /** @var string Descripción del correo de incidencias. */
    protected $description = 'Agrupa las recogidas caducadas para el siguiente día de apertura';

    /**
     * Agrupa los cierres sin comunicar durante la hora previa a la apertura.
     *
     * @return int ha terminado la revisión de los resúmenes de apertura
     */
    public function handle(): int
    {
        DB::setDefaultConnection('gestion');
        $ahora = now();
        foreach ([today(), today()->addDay()] as $dia) {
            $inicio = Horario::whereDate('dia', $dia)->min('inicio_real');
            if (! $inicio || $ahora->lt(Carbon::parse($inicio)->subHour()) || $ahora->gte(Carbon::parse($inicio))) {
                continue;
            }
            DB::transaction(function () use ($dia) {
                $personal = Usuario::where('rol', Usuario::ROL_ADMINISTRADOR)->where('activo', true)->lockForUpdate()->get();
                if ($personal->isEmpty() || Pedido::whereDate('dia_resumen', $dia)->exists()) {
                    return;
                }
                $pedidos = Pedido::where('cierre_automatico', true)->whereNull('dia_resumen')->lockForUpdate()->get();
                if ($pedidos->isEmpty()) {
                    return;
                }
                foreach ($personal as $persona) {
                    $persona->notify(new ResumenDeRecogidas($pedidos->pluck('codigo')->values()->all()));
                }
                Pedido::whereKey($pedidos->modelKeys())->update(['dia_resumen' => $dia->toDateString()]);
            });
        }

        return self::SUCCESS;
    }
}
