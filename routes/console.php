<?php

/**
 * Tareas programadas. En el servidor, el cron lanza «php artisan schedule:run»
 * cada minuto y Laravel decide qué toca; en local, «php artisan schedule:work».
 */

use App\Servicios\HorarioHabitual;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

// pedidos pendientes que ya no se pueden recoger
Schedule::command('pedidos:rechazar-pasados')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('pedidos:resumir-recogidas')->everyMinute()->withoutOverlapping();
Schedule::command('pedidos:avisar-adelantos')->everyFifteenMinutes()->withoutOverlapping();
Schedule::call(function () {
    DB::setDefaultConnection('gestion');
    app(HorarioHabitual::class)->aplicar(today(), today()->addDays(56));
})->dailyAt('00:05')->name('preparar-horario')->withoutOverlapping();
