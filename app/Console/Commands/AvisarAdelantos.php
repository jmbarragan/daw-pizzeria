<?php

/** Avisos a clientes cuando se amplía el calendario de recogida. */

namespace App\Console\Commands;

use App\Models\Horario;
use App\Models\Pedido;
use App\Notifications\AdelantoDisponible;
use App\Servicios\CambioDeRecogida;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Reúne en un aviso las aperturas anteriores a la recogida acordada. */
class AvisarAdelantos extends Command
{
    /** @var string Orden de avisos de adelanto. */
    protected $signature = 'pedidos:avisar-adelantos';

    /** @var string Ayuda de la búsqueda de nuevas franjas. */
    protected $description = 'Avisa al cliente si se abre una franja anterior a su pedido';

    /**
     * Busca pedidos con franjas anteriores y registra cada ofrecimiento al cliente.
     *
     * @param  CambioDeRecogida  $cambio  determina las franjas anteriores que siguen disponibles
     * @return int se han revisado los pedidos con posibilidad de adelanto
     */
    public function handle(CambioDeRecogida $cambio): int
    {
        DB::setDefaultConnection('gestion');
        Pedido::whereIn('estado', ['pendiente', 'aceptado'])
            ->whereHas('cliente', fn ($consulta) => $consulta->whereNotNull('email'))
            ->chunkById(100, function ($pedidos) use ($cambio) {
                foreach ($pedidos as $pedido) {
                    DB::transaction(function () use ($pedido, $cambio) {
                        $pedido = Pedido::lockForUpdate()->findOrFail($pedido->id);
                        $opciones = $cambio->opciones($pedido, true);
                        if (! $opciones) {
                            return;
                        }
                        $ids = array_unique(array_map(fn ($opcion) => explode('|', $opcion)[0], array_keys($opciones)));
                        $ultima = Horario::whereKey($ids)->max('modificado_en');
                        if ($ultima > $pedido->ultimo_aviso_adelanto) {
                            $pedido->forceFill(['ultimo_aviso_adelanto' => $ultima])->save();
                            (new AdelantoDisponible($pedido))->enviar();
                        }
                    });
                }
            });

        return self::SUCCESS;
    }
}
