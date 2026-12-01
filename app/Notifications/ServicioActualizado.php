<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class ServicioActualizado extends Notification
{
    use Queueable;

    public function __construct(
        private readonly object $servicio,
        private readonly string $estado
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toArray(object $notifiable): array
    {
        $url = $notifiable->hasRole('tecnico')
            ? route('tecnico.servicios.show', $this->servicio)
            : route('admin.servicios.show', $this->servicio);

        return [
            'mensaje' => "El servicio #{$this->servicio->id} cambió a estado ".str_replace('_', ' ', $this->estado).'.',
            'url' => $url,
            'servicio_id' => $this->servicio->id,
            'estado' => $this->estado,
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
