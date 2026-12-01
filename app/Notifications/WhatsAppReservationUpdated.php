<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WhatsAppReservationUpdated extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $message,
        private readonly string $url,
        private readonly int $reservationId,
        private readonly string $event
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'mensaje' => $this->message,
            'url' => $this->url,
            'reserva_id' => $this->reservationId,
            'evento' => $this->event,
        ];
    }
}
