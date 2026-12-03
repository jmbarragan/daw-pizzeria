<?php

/** Repara las posiciones de la carta y permite personalizar sus distintivos. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Ajusta los tipos de posición y añade el aspecto de cada alérgeno al catálogo. */
return new class extends Migration
{
    /**
     * Numera las categorías existentes antes de crear el índice único.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('categorias', fn (Blueprint $tabla) => $tabla->unsignedInteger('orden')->change());
        foreach (DB::table('categorias')->orderBy('orden')->orderBy('nombre')->orderBy('id')->pluck('id') as $posicion => $id) {
            DB::table('categorias')->where('id', $id)->update(['orden' => $posicion + 1]);
        }
        Schema::table('categorias', fn (Blueprint $tabla) => $tabla->unique('orden'));
        Schema::table('horarios', fn (Blueprint $tabla) => $tabla->unsignedSmallInteger('turno')->default(1)->change());
        Schema::table('alergenos', function (Blueprint $tabla) {
            $tabla->string('icono', 32)->nullable();
            $tabla->char('color', 7)->nullable();
        });
    }

    /**
     * Recupera los tipos anteriores y retira las preferencias gráficas.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('categorias', fn (Blueprint $tabla) => $tabla->dropUnique(['orden']));
        Schema::table('categorias', fn (Blueprint $tabla) => $tabla->unsignedTinyInteger('orden')->default(0)->change());
        Schema::table('horarios', fn (Blueprint $tabla) => $tabla->unsignedTinyInteger('turno')->default(1)->change());
        Schema::table('alergenos', fn (Blueprint $tabla) => $tabla->dropColumn(['icono', 'color']));
    }
};
