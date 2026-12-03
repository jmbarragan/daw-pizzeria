<?php

/** Correo de revisión de pedidos para los administradores activos. */

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Relación de pedidos cerrados por el planificador al acabar la jornada. */
class ResumenDeRecogidas extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Agrupa los pedidos cerrados desde el último envío.
     *
     * @param  list<string>  $codigos  referencias de los pedidos no recogidos
     */
    public function __construct(private array $codigos) {}

    /**
     * Entrega el resumen de apertura en el buzón del administrador.
     *
     * @return list<string> canales de entrega
     */
    public function via(): array
    {
        return ['mail'];
    }

    /**
     * Agrupa los códigos que el administrador puede revisar con el personal.
     *
     * @return MailMessage correo preparado para el envío
     */
    public function toMail(): MailMessage
    {
        return (new MailMessage)->subject('Pedidos pendientes de revisar en el local')
            ->line('Estos pedidos se han marcado como no recogidos al terminar su jornada:')
            ->line(implode(', ', $this->codigos))
            ->action('Revisar los pedidos', route('gestion.pedidos'));
    }
}
