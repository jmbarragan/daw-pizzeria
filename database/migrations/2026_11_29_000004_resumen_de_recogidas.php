<?php

/** Identificación de los pedidos no recogidos incluidos en el correo de apertura. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Distingue los cierres automáticos y el resumen en que se comunicaron. */
return new class extends Migration
{
    /**
     * Distingue los cierres automáticos y la fecha del resumen.
     *
     * @return void
     *
     * @throws QueryException al añadir el índice de resúmenes por fecha
     */
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $tabla) {
            $tabla->boolean('cierre_automatico')->default(false);
            $tabla->date('dia_resumen')->nullable()->index();
        });
    }

    /**
     * Elimina las marcas del resumen automático.
     *
     * @return void
     *
     * @throws QueryException al retirar los campos del cierre automático
     */
    public function down(): void
    {
        Schema::table('pedidos', fn (Blueprint $tabla) => $tabla->dropColumn(['cierre_automatico', 'dia_resumen']));
    }
};
