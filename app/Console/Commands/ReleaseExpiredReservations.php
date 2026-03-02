<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ReleaseExpiredReservations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventory:release-reservations';
    protected $description = 'Libera las reservas de productos que han expirado (24 horas)';

    public function handle(\App\Services\InventoryService $inventoryService)
    {
        $expiredReservas = \App\Models\Reserva::where('estado', 'pendiente')
            ->where('expires_at', '<', now())
            ->get();

        foreach ($expiredReservas as $reserva) {
            $inventoryService->releaseReservation($reserva->id);
            $this->info("Reserva #{$reserva->id} liberada.");
        }

        $this->info("Proceso de liberación completado.");
    }
}
