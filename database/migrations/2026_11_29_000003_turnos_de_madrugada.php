<?php

/** Los límites del turno incluyen fecha para comprobar las recogidas de madrugada. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** La fecha del servicio sigue siendo el día en que abre el turno. */
return new class extends Migration
{
    /**
     * Calcula los límites reales del turno y comprueba los solapes entre fechas.
     *
     * @return void
     *
     * @throws QueryException si los turnos existentes impiden añadir los límites de fecha
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE horarios DROP CHECK ck_horarios_horas,
            ADD CONSTRAINT ck_turno_con_duracion CHECK (hora_cierre <> hora_apertura),
            ADD inicio_real DATETIME GENERATED ALWAYS AS (TIMESTAMP(dia, hora_apertura)) STORED,
            ADD fin_real DATETIME GENERATED ALWAYS AS (TIMESTAMP(dia, hora_cierre) + INTERVAL (hora_cierre < hora_apertura) DAY) STORED,
            ADD INDEX ix_horarios_fin (fin_real)');
        $this->disparadores('inicio_real < TIMESTAMP(NEW.dia, NEW.hora_cierre) + INTERVAL (NEW.hora_cierre < NEW.hora_apertura) DAY
            AND fin_real > TIMESTAMP(NEW.dia, NEW.hora_apertura)');
    }

    /**
     * Recupera el horario de un solo día si los turnos existentes lo permiten.
     *
     * @return void
     *
     * @throws QueryException si se conserva algún turno que cruza medianoche
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE horarios ADD CONSTRAINT ck_horarios_horas CHECK (hora_cierre > hora_apertura)');
        $this->disparadores('dia = NEW.dia AND hora_apertura < NEW.hora_cierre AND hora_cierre > NEW.hora_apertura');
        DB::statement('ALTER TABLE horarios DROP CHECK ck_turno_con_duracion, DROP COLUMN inicio_real, DROP COLUMN fin_real');
    }

    /**
     * Evita que el final del turno del lunes pise la apertura del martes.
     *
     * @param  string  $solape  Condición de cruce entre intervalos para MySQL.
     * @return void
     *
     * @throws QueryException si falla la instalación del disparador
     */
    private function disparadores(string $solape): void
    {
        foreach (['alta' => 'INSERT', 'cambio' => 'UPDATE'] as $nombre => $operacion) {
            $otro = $nombre === 'cambio' ? ' AND id <> OLD.id' : '';
            DB::unprepared("DROP TRIGGER IF EXISTS trg_horarios_solape_{$nombre}");
            DB::unprepared("CREATE TRIGGER trg_horarios_solape_{$nombre} BEFORE {$operacion} ON horarios
                FOR EACH ROW BEGIN
                    IF EXISTS (SELECT 1 FROM horarios WHERE {$solape}{$otro}) THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El horario se solapa con otro turno';
                    END IF;
                END");
        }
    }
};
