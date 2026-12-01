<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\BroadcastMessage;

class ServicioCompletado extends Notification
{
    use Queueable;

    public $servicio;
    public $estado;

    /**
     * Create a new notification instance.
     */
    public function __construct($servicio, $estado = 'completado')
    {
        $this->servicio = $servicio;
        $this->estado = $estado;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        // siempre guardar en base de datos para la campana en el header; emitir en tiempo real
        if ($this->estado === 'completado') {
            return ['mail', 'database', 'broadcast'];
        }

        // para estados como 'en_progreso' enviar base de datos + broadcast (notificación ligera)
        return ['database', 'broadcast'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable)
    {
        if ($this->estado === 'completado') {
            return (new MailMessage)
                ->subject('¡Tu servicio está listo!')
                ->greeting('Hola ' . ($notifiable->name ?? ''))
                ->line('Te notificamos que tu servicio ha sido ')
                ->line('COMPLETADO')
                ->line('Puedes pasar a recogerlo a la galería cuando puedas.')
                ->action('Ver detalles', url('/servicios/' . $this->servicio->id));
        }

        // para estados como 'en_progreso' enviar un mail muy corto si llega aquí
        return (new MailMessage)
            ->subject('Actualización de estado de tu servicio')
            ->greeting('Hola ' . ($notifiable->name ?? ''))
            ->line('El estado de tu servicio ha cambiado a: ' . strtoupper($this->estado));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $estadoTexto = str_replace('_', ' ', ucfirst($this->estado));
        $mensaje = match ($this->estado) {
            'completado' => 'Tu servicio ha sido completado. Ya puedes pasar a recoger tu equipo a la galería.',
            'finalizado' => 'Tu servicio ha sido finalizado.',
            'en_progreso' => 'Tu servicio está en progreso.',
            'iniciado' => 'Tu servicio fue iniciado.',
            'pendiente' => 'Tu servicio está pendiente.',
            default => "El estado de tu servicio cambió a {$estadoTexto}.",
        };

        return [
            'mensaje' => $mensaje,
            'url' => '/mis-servicios/' . $this->servicio->id,
            'servicio_id' => $this->servicio->id,
            'estado' => $this->estado,
        ];
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
