<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CompraActualizada extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $mensaje,
        private readonly string $url,
        private readonly int $ventaId,
        private readonly string $evento
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'mensaje' => $this->mensaje,
            'url' => $this->url,
            'venta_id' => $this->ventaId,
            'evento' => $this->evento,
        ];
    }
}
