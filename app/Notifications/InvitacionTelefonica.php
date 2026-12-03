<?php

/** Correo para guardar un pedido telefónico en la cuenta del cliente. */

namespace App\Notifications;

use App\Models\Cliente;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** El empleado toma el pedido y el titular del correo decide si activa su cuenta. */
class InvitacionTelefonica extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Conserva la dirección de activación de este pedido.
     *
     * @param  string  $enlace  dirección personal de activación
     */
    public function __construct(private string $enlace) {}

    /**
     * Envía la invitación a la dirección facilitada durante la llamada.
     *
     * @param  Cliente  $cliente  titular del pedido
     * @return list<string> canales de entrega
     */
    public function via(Cliente $cliente): array
    {
        return ['mail'];
    }

    /**
     * Facilita el enlace personal para establecer la contraseña durante las próximas 24 horas.
     *
     * @param  Cliente  $cliente  titular del pedido
     * @return MailMessage correo preparado para el envío
     */
    public function toMail(Cliente $cliente): MailMessage
    {
        return (new MailMessage)->subject('Tu cuenta y tu pedido telefónico')
            ->line('Para guardar este pedido en tu cuenta, abre el enlace en las próximas 24 horas.')
            ->action('Guardar mi pedido', $this->enlace);
    }
}
