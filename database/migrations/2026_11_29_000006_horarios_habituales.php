<?php

/** Vigencia de los turnos de temporada y fechas con horario excepcional. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Reglas de temporada y fechas que el personal ha ajustado a mano. */
return new class extends Migration
{
    /**
     * Crea las reglas y conserva como excepciones las fechas preparadas.
     *
     * @return void
     *
     * @throws QueryException si no se pueden crear las reglas o sus excepciones
     */
    public function up(): void
    {
        Schema::create('horarios_habituales', function (Blueprint $tabla) {
            $tabla->increments('id');
            $tabla->date('desde');
            $tabla->unsignedTinyInteger('dia_semana');
            $tabla->json('turnos');
            $tabla->unique(['desde', 'dia_semana']);
        });
        Schema::create('excepciones_horario', fn (Blueprint $tabla) => $tabla->date('dia')->primary());
        DB::statement('INSERT INTO excepciones_horario (dia) SELECT DISTINCT dia FROM horarios');
    }

    /**
     * Retira las reglas conservando las fechas concretas de los turnos.
     *
     * @return void
     *
     * @throws QueryException al retirar el horario habitual
     */
    public function down(): void
    {
        Schema::dropIfExists('excepciones_horario');
        Schema::dropIfExists('horarios_habituales');
    }
};
