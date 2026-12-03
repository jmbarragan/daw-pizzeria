<?php

/** Persistencia de las propuestas de adelanto y de la fecha original del pedido. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Conserva el año original del código al mover una recogida de diciembre a enero. */
return new class extends Migration
{
    /**
     * Permite cambiar de día manteniendo el código inicial.
     *
     * @return void
     *
     * @throws QueryException si falla la relación entre la solicitud y el turno
     */
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $tabla) {
            $tabla->date('fecha_inicial')->nullable();
            $tabla->dateTime('ultimo_aviso_adelanto')->nullable();
        });
        DB::statement("ALTER TABLE pedidos DROP CHECK ck_pedidos_codigo, ADD CONSTRAINT ck_codigo_original
            CHECK (codigo REGEXP '^[0-9A-F]{6}[0-9]{2}$' AND RIGHT(codigo, 2) = DATE_FORMAT(COALESCE(fecha_inicial, fecha_prevista), '%y'))");
        Schema::create('solicitudes_adelanto', function (Blueprint $tabla) {
            $tabla->unsignedInteger('pedido_id')->primary();
            $tabla->unsignedSmallInteger('turno_id');
            $tabla->dateTime('hora');
            $tabla->foreign('pedido_id')->references('id')->on('pedidos');
        });
        Schema::table('horarios', function (Blueprint $tabla) {
            $tabla->timestamp('modificado_en')->useCurrent()->useCurrentOnUpdate();
        });
    }

    /**
     * Retira las solicitudes y recupera la validación del año del código.
     *
     * @return void
     *
     * @throws QueryException al retirar la información de los adelantos
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE pedidos DROP CHECK ck_codigo_original, ADD CONSTRAINT ck_pedidos_codigo
            CHECK (codigo REGEXP '^[0-9A-F]{6}[0-9]{2}$' AND RIGHT(codigo, 2) = DATE_FORMAT(fecha_prevista, '%y'))");
        Schema::dropIfExists('solicitudes_adelanto');
        Schema::table('pedidos', fn (Blueprint $tabla) => $tabla->dropColumn(['fecha_inicial', 'ultimo_aviso_adelanto']));
        Schema::table('horarios', fn (Blueprint $tabla) => $tabla->dropColumn('modificado_en'));
    }
};
