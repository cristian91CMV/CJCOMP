<?php

namespace App\Console\Commands;

use App\Models\Reserva;
use App\Services\InventoryService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class ReleaseExpiredReservations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventory:release-reservations';
    protected $description = 'Libera las reservas de productos que han expirado (24 horas)';

    public function handle(InventoryService $inventoryService): int
    {
        $expiredReservas = Reserva::where('estado', 'pendiente')
            ->where('expires_at', '<', now())
            ->whereDoesntHave('venta.comprobantes', function (Builder $query): void {
                $query->whereColumn('comprobantes.fecha_envio', '<=', 'reservas.expires_at');
            })
            ->get();

        foreach ($expiredReservas as $reserva) {
            if ($inventoryService->releaseReservation($reserva->id)) {
                $this->info("Reserva #{$reserva->id} liberada.");
            }
        }

        $this->info("Proceso de liberación completado.");

        return self::SUCCESS;
    }
}
