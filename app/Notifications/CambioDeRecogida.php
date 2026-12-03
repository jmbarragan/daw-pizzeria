<?php

/** Aviso al confirmar una nueva hora de recogida. */

namespace App\Notifications;

use App\Models\Cliente;
use Illuminate\Notifications\Messages\MailMessage;

/** Confirmación separada del primer correo de aceptación del pedido. */
class CambioDeRecogida extends AvisoDePedido
{
    /**
     * Comunica la nueva fecha y hora confirmadas por el local.
     *
     * @param  Cliente  $cliente  titular del pedido
     * @return MailMessage correo preparado para el envío
     */
    public function toMail(Cliente $cliente): MailMessage
    {
        return $this->resumen($this->mensaje($cliente, 'Nueva hora de recogida')
            ->line('Te esperamos el '.$this->pedido->hora_recogida->format('d/m/Y').' a las '.$this->pedido->hora_recogida->format('H:i').'.'));
    }
}
