<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class ServicioAsignado extends Notification
{
    use Queueable;

    public function __construct(private readonly object $servicio)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'mensaje' => 'Se te asignó el servicio #'.$this->servicio->id.': '.$this->servicio->nombre_servicio,
            'url' => '/tecnico/servicios/'.$this->servicio->id,
            'servicio_id' => $this->servicio->id,
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
