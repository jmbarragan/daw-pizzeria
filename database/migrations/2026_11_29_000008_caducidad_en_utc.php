<?php

/** Las invitaciones conservan su instante de vencimiento al cambiar el reloj del local. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Convierte los vencimientos ya emitidos entre hora local y UTC. */
return new class extends Migration
{
    /**
     * Conserva la caducidad de los enlaces emitidos antes de usar UTC.
     *
     * @return void
     */
    public function up(): void
    {
        $this->convertir(config('app.timezone'), 'UTC');
    }

    /**
     * Devuelve los vencimientos al reloj que usaba la versión anterior.
     *
     * @return void
     */
    public function down(): void
    {
        $this->convertir('UTC', config('app.timezone'));
    }

    /**
     * Reexpresa cada fecha sin modificar el destinatario ni la huella del enlace.
     *
     * @param  string  $origen  zona en que se guardaron las fechas
     * @param  string  $destino  zona que usará la aplicación al comprobarlas
     * @return void
     */
    private function convertir(string $origen, string $destino): void
    {
        DB::transaction(function () use ($origen, $destino) {
            DB::table('invitaciones_telefonicas')->select('pedido_id', 'caduca')->whereNull('cuenta_id')
                ->lockForUpdate()->chunkById(200, function ($filas) use ($origen, $destino) {
                    foreach ($filas as $fila) {
                        DB::table('invitaciones_telefonicas')->where('pedido_id', $fila->pedido_id)
                            ->update(['caduca' => Carbon::parse($fila->caduca, $origen)->setTimezone($destino)]);
                    }
                }, 'pedido_id');
        });
    }
};
