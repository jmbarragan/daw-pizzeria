<?php

/** Rutas y crédito de las fotografías opcionales de la carta. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Guarda la referencia y los derechos de las fotografías que sube el personal. */
return new class extends Migration
{
    /**
     * Añade al producto la huella de la fotografía y su crédito.
     *
     * @return void
     *
     * @throws QueryException al reservar las columnas de fotografía y crédito
     */
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $tabla) {
            $tabla->char('fotografia', 64)->nullable();
            $tabla->string('credito_fotografia')->nullable();
        });
    }

    /**
     * Retira los campos de fotografía del catálogo.
     *
     * @return void
     *
     * @throws QueryException al retirar las referencias de las fotografías
     */
    public function down(): void
    {
        Schema::table('productos', fn (Blueprint $tabla) => $tabla->dropColumn(['fotografia', 'credito_fotografia']));
    }
};
