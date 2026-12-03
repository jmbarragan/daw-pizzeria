<?php

/** Las líneas de los pedidos telefónicos pueden superar las veinte unidades. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** Las cantidades del canal telefónico pueden superar las de la cesta pública. */
return new class extends Migration
{
    /**
     * Amplía la columna conservando las líneas existentes.
     *
     * @return void
     *
     * @throws QueryException al ampliar la columna de unidades
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE lineas_pedido DROP CHECK ck_lineas_pedido_cantidad,
            MODIFY cantidad INT UNSIGNED NOT NULL,
            ADD CONSTRAINT ck_cantidad_positiva CHECK (cantidad > 0)');
    }

    /**
     * Recupera el límite anterior si todas las líneas caben en él.
     *
     * @return void
     *
     * @throws QueryException si hay líneas con cantidades superiores a la capacidad anterior
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE lineas_pedido DROP CHECK ck_cantidad_positiva,
            MODIFY cantidad TINYINT UNSIGNED NOT NULL,
            ADD CONSTRAINT ck_lineas_pedido_cantidad CHECK (cantidad BETWEEN 1 AND 20)');
    }
};
