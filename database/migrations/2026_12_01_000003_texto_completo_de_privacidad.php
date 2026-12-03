<?php

/** Integra el aviso de correo recordado en el texto editable de privacidad. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Conserva el texto existente y añade el apartado que antes publicaba la plantilla. */
return new class extends Migration
{
    /**
     * Completa las políticas publicadas que todavía carecen del apartado.
     *
     * @return void
     */
    public function up(): void
    {
        $ajuste = DB::table('ajustes')->where('clave', 'politica_privacidad');
        $texto = $ajuste->value('valor');
        if (is_string($texto) && ! str_contains($texto, 'Correo recordado en este dispositivo')) {
            $ajuste->update(['valor' => rtrim($texto)."\n\nCorreo recordado en este dispositivo\n"
                .'Si marcas «Recordar mi correo», el navegador podrá rellenarlo durante 30 días. '
                .'Puedes olvidarlo desmarcando la casilla en la pantalla de acceso. Seguirás entrando con tu contraseña.']);
        }
    }

    /**
     * Conserva el texto publicado para proteger las ediciones posteriores.
     *
     * @return void
     */
    public function down(): void {}
};
