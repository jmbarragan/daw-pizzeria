<?php

/** Guarda la versión de privacidad aceptada y el teléfono del personal. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Añade los dos campos que se consultan al confirmar un pedido o editar una cuenta. */
return new class extends Migration
{
    /**
     * Deja los campos vacíos para las cuentas creadas antes de esta migración.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('clientes', fn (Blueprint $tabla) => $tabla->char('privacidad_aceptada', 64)->nullable());
        Schema::table('usuarios', fn (Blueprint $tabla) => $tabla->string('telefono', 20)->nullable());
    }

    /**
     * Retira la versión aceptada y el teléfono del personal al volver al esquema anterior.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('clientes', fn (Blueprint $tabla) => $tabla->dropColumn('privacidad_aceptada'));
        Schema::table('usuarios', fn (Blueprint $tabla) => $tabla->dropColumn('telefono'));
    }
};
