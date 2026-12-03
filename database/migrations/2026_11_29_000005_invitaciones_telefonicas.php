<?php

/** Vínculo entre la llamada, el pedido y la activación de la cuenta por correo. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Una invitación por pedido telefónico, canjeable una sola vez. */
return new class extends Migration
{
    /**
     * Guarda el destinatario y la caducidad de cada enlace.
     *
     * @return void
     *
     * @throws QueryException al crear las referencias al pedido y a su cuenta
     */
    public function up(): void
    {
        Schema::create('invitaciones_telefonicas', function (Blueprint $tabla) {
            $tabla->unsignedInteger('pedido_id')->primary();
            $tabla->char('huella', 64)->unique();
            $tabla->char('destinatario', 64);
            $tabla->dateTime('caduca');
            $tabla->unsignedInteger('cuenta_id')->nullable()->index();
            $tabla->foreign('pedido_id')->references('id')->on('pedidos');
            $tabla->foreign('cuenta_id')->references('id')->on('clientes');
        });
    }

    /**
     * Retira las invitaciones y las asociaciones que se hicieron desde ellas.
     *
     * @return void
     *
     * @throws QueryException al eliminar el registro de invitaciones
     */
    public function down(): void
    {
        Schema::dropIfExists('invitaciones_telefonicas');
    }
};
