<?php

namespace App\Observers;

use App\Models\Servicio;

class ServicioObserver
{
    /**
     * Handle the Servicio "created" event.
     */
    public function created(Servicio $servicio): void
    {
        // Notificar sólo al admin principal (Vladimir) cuando un cliente agende un servicio
        $admin = \App\Models\User::where('email', 'cjcompsite2025@gmail.com')->first();
        if ($admin) {
            $admin->notify(new \App\Notifications\ServicioAgendado($servicio));
        }
    }

    /**
     * Handle the Servicio "updated" event.
     */
    public function updated(Servicio $servicio): void
    {
        // Notificar al cliente cuando el estado sea 'completado' o 'en_progreso'
        if ($servicio->isDirty('estado')) {
            $user = $servicio->cliente->user ?? null;
            if ($user && in_array($servicio->estado, ['completado', 'en_progreso'])) {
                $user->notify(new \App\Notifications\ServicioCompletado($servicio, $servicio->estado));
            }
        }
    }

    /**
     * Handle the Servicio "deleted" event.
     */
    public function deleted(Servicio $servicio): void
    {
        //
    }

    /**
     * Handle the Servicio "restored" event.
     */
    public function restored(Servicio $servicio): void
    {
        //
    }

    /**
     * Handle the Servicio "force deleted" event.
     */
    public function forceDeleted(Servicio $servicio): void
    {
        //
    }
}
