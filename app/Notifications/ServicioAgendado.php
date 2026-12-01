<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\BroadcastMessage;

class ServicioAgendado extends Notification
{
    use Queueable;

    public $servicio;

    /**
     * Create a new notification instance.
     */
    public function __construct($servicio)
    {
        $this->servicio = $servicio;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database', 'broadcast'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('¡Nuevo Servicio Agendado!')
            ->line('Un cliente ha agendado un nuevo servicio.')
            ->line('Servicio: ' . $this->servicio->nombre_servicio)
            ->action('Ver en el Panel', url('/admin/servicios'));
    }

    public function toArray($notifiable)
    {
        $url = '/admin/servicios';
        if ($notifiable->hasRole('tecnico')) {
            $url = '/tecnico/servicios/'.$this->servicio->id;
        }

        return [
            'mensaje' => 'El cliente ' . ($this->servicio->cliente->nombre ?? 'Cliente') .
                ' ha agendado un servicio: ' . $this->servicio->nombre_servicio,
            'url' => $url,
            'servicio_id' => $this->servicio->id,
        ];
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
