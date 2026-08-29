<?php

namespace App\Services;

use App\Models\Producto;
use App\Models\ProductoItem;
use App\Models\Reserva;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class InventoryService
{
    /**
     * Register a product entry and update PMP cost.
     */
    public function registerEntry(int $productId, int $quantity, float $unitCost, array $serialNumbers = [])
    {
        return DB::transaction(function () use ($productId, $quantity, $unitCost, $serialNumbers) {
            $product = Producto::findOrFail($productId);

            $currentStock = $product->stock_fisico;
            $currentPmp = $product->costo_pmp;

            // PMP = ((StockActual * CostoActual) + (NuevaCantidad * NuevoCosto)) / StockTotal
            $totalStock = $currentStock + $quantity;
            $newPmp = (($currentStock * $currentPmp) + ($quantity * $unitCost)) / ($totalStock > 0 ? $totalStock : 1);

            $product->update([
                'stock_fisico' => $totalStock,
                'costo_pmp' => $newPmp
            ]);

            // Register items (serial numbers)
            foreach ($serialNumbers as $serial) {
                ProductoItem::create([
                    'producto_id' => $productId,
                    'numero_serie' => $serial,
                    'estado' => 'disponible'
                ]);
            }

            return $product;
        });
    }

    /**
     * Reserve a product for a user.
     */
    public function reserveProduct(int $productId, int $userId)
    {
        return DB::transaction(function () use ($productId, $userId) {
            $product = Producto::findOrFail($productId);

            if ($product->stock_disponible <= 0) {
                throw new \Exception("No hay stock disponible para reservar.");
            }

            $product->increment('stock_reservado');

            $reserva = Reserva::create([
                'user_id' => $userId,
                'producto_id' => $productId,
                'estado' => 'pendiente',
                'expires_at' => Carbon::now()->addHours(24)
            ]);

            return $reserva;
        });
    }

    /**
     * Confirm a sale, discounting physical stock and releasing reservation.
     */
    public function confirmSale(int $reservaId, array $itemIds = [])
    {
        return DB::transaction(function () use ($reservaId, $itemIds) {
            $reserva = Reserva::findOrFail($reservaId);
            $product = $reserva->producto;

            if ($reserva->estado !== 'pendiente') {
                throw new \Exception("La reserva no está pendiente.");
            }

            // Update product stock
            $product->decrement('stock_fisico');
            $product->decrement('stock_reservado');

            // Update reservation status
            $reserva->update(['estado' => 'confirmada']);

            // Update item status to sold
            ProductoItem::whereIn('id', $itemIds)->update(['estado' => 'vendido']);

            return true;
        });
    }

    /**
     * Release an expired reservation.
     */
    public function releaseReservation(int $reservaId)
    {
        return DB::transaction(function () use ($reservaId) {
            $reserva = Reserva::findOrFail($reservaId);
            $product = $reserva->producto;

            if ($reserva->estado === 'pendiente') {
                $product->decrement('stock_reservado');
                $reserva->update(['estado' => 'expirada']);
            }

            return true;
        });
    }
}
