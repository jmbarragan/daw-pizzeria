<?php

/** Guarda las franjas suprimidas para que el calendario habitual no vuelva a abrirlas. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Conserva las bajas de un turno diario o semanal desde una fecha. */
return new class extends Migration
{
    /**
     * Crea el registro de franjas que se omiten.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('omisiones_horario', function (Blueprint $tabla) {
            $tabla->date('desde');
            $tabla->unsignedTinyInteger('dia_semana');
            $tabla->time('hora_apertura');
            $tabla->time('hora_cierre');
            $tabla->primary(['desde', 'dia_semana', 'hora_apertura', 'hora_cierre'], 'pk_omisiones_horario');
        });
    }

    /**
     * Retira el registro de omisiones.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('omisiones_horario');
    }
};
