<?php

/** Correo que invita a consultar una recogida anterior. */

namespace App\Notifications;

use App\Models\Cliente;
use Illuminate\Notifications\Messages\MailMessage;

/** Invitación a adelantar el encargo cuando el local abre un turno anterior. */
class AdelantoDisponible extends AvisoDePedido
{
    /**
     * Invita a consultar las franjas recién abiertas desde el seguimiento.
     *
     * @param  Cliente  $cliente  titular del pedido
     * @return MailMessage correo preparado para el envío
     */
    public function toMail(Cliente $cliente): MailMessage
    {
        return $this->resumen($this->mensaje($cliente, 'Hay un turno anterior para tu pedido')
            ->line('Hemos abierto nuevas horas de recogida. Si te viene mejor alguna, puedes solicitarla desde el seguimiento.'));
    }
}
