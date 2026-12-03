<?php

/** Selección de franjas y cambio de una recogida confirmada. */

namespace App\Servicios;

use App\Models\Horario;
use App\Models\Pedido;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Reúne las franjas que todavía pueden elegirse y vuelve a comprobarlas al confirmar. */
class CambioDeRecogida
{
    /**
     * Obtiene las horas de recogida que aún se pueden ofrecer.
     *
     * @param  Pedido  $pedido  encargo y fecha de referencia
     * @param  bool  $adelanto  limita la selección a las nuevas franjas anteriores
     * @return array<string,string> turno y hora como valor, fecha civil como etiqueta
     */
    public function opciones(Pedido $pedido, bool $adelanto): array
    {
        if (! in_array($pedido->estado, $adelanto ? ['pendiente', 'aceptado'] : ['pendiente', 'aceptado', 'listo'], true)) {
            return [];
        }
        $limite = $pedido->hora_recogida ?? $pedido->fecha_prevista->copy()->startOfDay();
        if ($pedido->fecha_prevista->lt(today()) && ! Horario::whereDate('dia', $pedido->fecha_prevista)->where('fin_real', '>', now())->exists()) {
            return [];
        }
        $turnos = Horario::where('fin_real', '>', now())
            ->when($adelanto, fn ($consulta) => $consulta->where('inicio_real', '<', $limite)->where('modificado_en', '>', $pedido->creado_en))
            ->orderBy('inicio_real')->get();
        $opciones = [];
        foreach ($turnos as $turno) {
            $fin = Carbon::parse($turno->fin_real);
            for ($hora = Carbon::parse($turno->inicio_real); $hora->lt($fin); $hora->addMinutes(15)) {
                if ($hora->gt(now()) && (! $adelanto || $hora->lt($limite))) {
                    $opciones[$turno->id.'|'.$hora->format('H:i')] = $hora->format('d/m/Y H:i');
                }
            }
        }

        return $opciones;
    }

    /**
     * El personal confirma la hora definitiva y el cliente recibe un correo si facilitó dirección.
     *
     * @param  Pedido  $pedido  encargo pendiente de reprogramar
     * @param  string  $opcion  turno y hora seleccionados
     * @param  bool  $contactado  el personal ha informado por teléfono
     * @param  int  $empleado  responsable del cambio
     * @return void
     *
     * @throws ValidationException si la hora ha caducado o falta avisar por teléfono
     */
    public function cambiar(Pedido $pedido, string $opcion, bool $contactado, int $empleado): void
    {
        DB::transaction(function () use ($pedido, $opcion, $contactado, $empleado) {
            [$id, $hora] = array_pad(explode('|', $opcion, 2), 2, '');
            $turno = Horario::lockForUpdate()->findOrFail($id);
            $pedido = Pedido::lockForUpdate()->findOrFail($pedido->id);
            if (! isset($this->opciones($pedido, false)[$opcion])) {
                throw ValidationException::withMessages(['franja' => 'La hora ya no está disponible. Revisa el pedido.']);
            }
            if (! $pedido->cliente->email && ! $contactado) {
                throw ValidationException::withMessages(['franja' => 'Contacta por teléfono con el cliente y confirma el aviso.']);
            }
            $pedido->forceFill([
                'estado' => $pedido->estado === 'pendiente' ? 'aceptado' : $pedido->estado,
                'usuario_id' => $empleado, 'decidido_en' => $pedido->decidido_en ?? now(),
                'fecha_inicial' => $pedido->fecha_inicial ?? $pedido->fecha_prevista->toDateString(),
                'fecha_prevista' => $turno->dia->toDateString(), 'horario_id' => $id,
                'hora_recogida' => $turno->fechaDeRecogida($hora),
            ])->save();
            DB::table('solicitudes_adelanto')->where('pedido_id', $pedido->id)->delete();
            (new \App\Notifications\CambioDeRecogida($pedido))->enviar();
        }, 3);
    }
}
