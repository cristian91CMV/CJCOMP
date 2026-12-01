<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\DetalleVenta;
use App\Models\Kardex;
use App\Models\HistorialVenta;
use App\Models\Producto;
use App\Models\ProductoItem;
use App\Models\Reserva;
use App\Models\Venta;
use App\Notifications\CompraActualizada;
use App\Notifications\WhatsAppReservationUpdated;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class InventoryService
{
    public const WHATSAPP_REQUEST_MINUTES = 60;
    public const WHATSAPP_RESERVATION_HOURS = 24;

    /**
     * Register stock received from a supplier or as an opening balance.
     */
    public function registerEntry(
        int $productId,
        int $quantity,
        ?float $unitCost,
        array $serialNumbers = [],
        ?int $compraId = null
    ): Producto {
        $serialNumbers = array_map(static fn ($serial) => trim((string) $serial), $serialNumbers);
        if (
            $quantity < 1
            || count($serialNumbers) !== $quantity
            || count(array_unique($serialNumbers)) !== $quantity
            || in_array('', $serialNumbers, true)
        ) {
            throw new \InvalidArgumentException('Cada unidad recibida debe tener un número de serie único.');
        }

        if ($unitCost !== null && $unitCost < 0) {
            throw new \InvalidArgumentException('El costo unitario no puede ser negativo.');
        }

        if ($compraId !== null && $unitCost === null) {
            throw new \InvalidArgumentException('Una compra debe registrar su costo unitario.');
        }

        return DB::transaction(function () use ($productId, $quantity, $unitCost, $serialNumbers, $compraId) {
            $product = Producto::whereKey($productId)->lockForUpdate()->firstOrFail();
            $purchase = $compraId === null ? null : Compra::whereKey($compraId)->lockForUpdate()->firstOrFail();

            foreach ($serialNumbers as $serial) {
                ProductoItem::create([
                    'producto_id' => $productId,
                    'numero_serie' => $serial,
                    'estado' => 'disponible',
                    'costo_unitario' => $unitCost,
                ]);
            }

            $product->increment('stock', $quantity);

            if ($purchase !== null) {
                DetalleCompra::create([
                    'compra_id' => $purchase->id,
                    'producto_id' => $product->id,
                    'descripcion' => $product->nombre,
                    'cantidad_compra' => $quantity,
                    'costo_compra' => $unitCost,
                ]);

                $purchase->update(['estado' => 'confirmada']);
            }

            Kardex::create([
                'producto_id' => $product->id,
                'fecha' => now(),
                'tipo_movimiento' => 'entrada',
                'cantidad_movimiento' => $quantity,
                'costo_movimiento' => $unitCost,
                'compra_id' => $purchase?->id,
            ]);

            return $product->refresh();
        });
    }

    /**
     * Reserve a product for a user.
     */
    public function reserveProduct(int $productId, int $userId, ?int $ventaId = null, int $quantity = 1)
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('La cantidad a reservar debe ser mayor que cero.');
        }

        $this->releaseExpiredReservationsForProduct($productId);

        return DB::transaction(function () use ($productId, $userId, $ventaId, $quantity) {
            $product = Producto::whereKey($productId)->lockForUpdate()->firstOrFail();

            if ($ventaId === null) {
                $existingReservation = Reserva::where('user_id', $userId)
                    ->where('producto_id', $productId)
                    ->whereNull('venta_id')
                    ->where('estado', 'pendiente')
                    ->whereNotNull('whatsapp_confirmed_at')
                    ->whereNull('cancelled_at')
                    ->where('expires_at', '>', now())
                    ->lockForUpdate()
                    ->first();

                if ($existingReservation !== null) {
                    return $existingReservation;
                }
            }

            if ($product->stock_disponible < $quantity) {
                throw new \Exception("No hay stock disponible para reservar.");
            }

            $product->increment('stock_reservado', $quantity);

            $reserva = Reserva::create([
                'user_id' => $userId,
                'producto_id' => $productId,
                'venta_id' => $ventaId,
                'estado' => 'pendiente',
                'cantidad' => $quantity,
                'expires_at' => Carbon::now()->addHours(self::WHATSAPP_RESERVATION_HOURS),
                'whatsapp_confirmed_at' => $ventaId === null ? now() : null,
            ]);

            return $reserva;
        });
    }

    /**
     * Create a WhatsApp contact request without withholding inventory.
     */
    public function createWhatsAppReservationRequest(int $productId, int $userId, int $quantity = 1): Reserva
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('La cantidad a solicitar debe ser mayor que cero.');
        }

        $this->releaseExpiredReservationsForProduct($productId);

        return DB::transaction(function () use ($productId, $userId, $quantity): Reserva {
            $product = Producto::whereKey($productId)->lockForUpdate()->firstOrFail();
            $existingRequest = Reserva::where('user_id', $userId)
                ->where('producto_id', $productId)
                ->whereNull('venta_id')
                ->where('estado', 'pendiente')
                ->whereNull('cancelled_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if ($existingRequest !== null) {
                return $existingRequest;
            }

            if ($product->stock_disponible < $quantity) {
                throw ValidationException::withMessages([
                    'reserva' => 'Este producto ya no tiene unidades disponibles. Actualiza la página y vuelve a intentarlo.',
                ]);
            }

            return Reserva::create([
                'user_id' => $userId,
                'producto_id' => $productId,
                'venta_id' => null,
                'estado' => 'pendiente',
                'cantidad' => $quantity,
                'expires_at' => now()->addMinutes(self::WHATSAPP_REQUEST_MINUTES),
            ]);
        });
    }

    /**
     * Confirm a WhatsApp request after staff has received its reference code.
     * The 24-hour stock hold starts only after this transaction succeeds.
     */
    public function confirmWhatsAppReservation(int $reservationId, int $adminId): ?Reserva
    {
        $snapshot = Reserva::whereKey($reservationId)->firstOrFail();
        if ($snapshot->venta_id !== null) {
            throw new \LogicException('Esta solicitud no pertenece al flujo de WhatsApp.');
        }

        return DB::transaction(function () use ($snapshot, $adminId): ?Reserva {
            $product = Producto::whereKey($snapshot->producto_id)->lockForUpdate()->firstOrFail();
            $reservation = Reserva::whereKey($snapshot->id)->lockForUpdate()->firstOrFail();

            if ($reservation->venta_id !== null || $reservation->estado !== 'pendiente' || $reservation->cancelled_at !== null) {
                return null;
            }

            if ($reservation->expires_at->lessThanOrEqualTo(now())) {
                if ($reservation->holdsStock()) {
                    $this->decrementReservedStock($product, $reservation);
                }
                $reservation->update(['estado' => 'expirada']);

                return null;
            }

            if ($reservation->whatsapp_confirmed_at !== null) {
                return null;
            }

            if ($product->stock_disponible < $reservation->cantidad) {
                $reservation->update(['estado' => 'expirada']);

                return null;
            }

            $product->increment('stock_reservado', $reservation->cantidad);
            $reservation->update([
                'whatsapp_confirmed_at' => now(),
                'whatsapp_confirmed_by' => $adminId,
                'expires_at' => now()->addHours(self::WHATSAPP_RESERVATION_HOURS),
            ]);

            return $reservation->fresh();
        });
    }

    /**
     * Cancel an open WhatsApp request and release its hold, if it has one.
     */
    public function cancelWhatsAppReservation(
        int $reservationId,
        int $actorId,
        ?int $ownerUserId = null
    ): bool {
        $snapshot = Reserva::whereKey($reservationId)->firstOrFail();
        if ($snapshot->venta_id !== null) {
            throw new \LogicException('Solo se pueden cancelar reservas del flujo de WhatsApp.');
        }

        return DB::transaction(function () use ($snapshot, $actorId, $ownerUserId): bool {
            $product = Producto::whereKey($snapshot->producto_id)->lockForUpdate()->firstOrFail();
            $reservation = Reserva::whereKey($snapshot->id)->lockForUpdate()->firstOrFail();

            if ($ownerUserId !== null && $reservation->user_id !== $ownerUserId) {
                abort(404);
            }

            if ($reservation->estado !== 'pendiente' || $reservation->cancelled_at !== null) {
                return false;
            }

            if ($reservation->holdsStock()) {
                $this->decrementReservedStock($product, $reservation);
            }

            if ($reservation->expires_at->lessThanOrEqualTo(now())) {
                $reservation->update(['estado' => 'expirada']);

                return false;
            }

            $reservation->update([
                'estado' => 'expirada',
                'cancelled_at' => now(),
                'cancelled_by' => $actorId,
            ]);

            return true;
        });
    }

    /**
     * Lazily release expired holds for the product currently being viewed/requested.
     */
    public function releaseExpiredReservationsForProduct(int $productId): void
    {
        $reservationIds = Reserva::where('producto_id', $productId)
            ->where('estado', 'pendiente')
            ->where('expires_at', '<=', now())
            ->pluck('id');

        foreach ($reservationIds as $reservationId) {
            $this->releaseReservation((int) $reservationId);
        }
    }

    private function decrementReservedStock(Producto $product, Reserva $reservation): void
    {
        if ($product->stock_reservado < $reservation->cantidad) {
            throw new \RuntimeException('La reserva no tiene stock reservado para liberar.');
        }

        $product->decrement('stock_reservado', $reservation->cantidad);
    }

    /**
     * Confirm a sale, discounting physical stock and releasing reservation.
     */
    public function confirmSale(int $reservaId, array $itemIds = [], ?int $ventaId = null): bool
    {
        return DB::transaction(function () use ($reservaId, $itemIds, $ventaId) {
            $sale = $ventaId === null ? null : Venta::whereKey($ventaId)->lockForUpdate()->firstOrFail();
            if ($sale?->estado === 'confirmada') {
                return false;
            }

            $reservations = $sale?->reservas()->exists()
                ? $sale->reservas()->orderBy('producto_id')->orderBy('id')->lockForUpdate()->get()
                : collect([Reserva::whereKey($reservaId)->lockForUpdate()->firstOrFail()]);

            if (count(array_unique($itemIds)) > 1) {
                throw new \InvalidArgumentException('Una reserva no admite una lista ambigua de números de serie.');
            }

            foreach ($reservations as $reservation) {
                if ($reservation->venta_id !== null && $reservation->venta_id !== $ventaId) {
                    throw new \LogicException('La reserva no pertenece a la venta indicada.');
                }
                if (!in_array($reservation->estado, ['pendiente', 'expirada'], true)) {
                    throw ValidationException::withMessages([
                        'comprobante' => 'Una de las reservas de la venta ya no puede confirmarse.',
                    ]);
                }
            }

            $quantities = $reservations->groupBy('producto_id')
                ->map(fn ($productReservations) => $productReservations->sum('cantidad'));
            $products = Producto::whereIn('id', $quantities->keys())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);
                $expiredQuantity = $reservations
                    ->where('producto_id', $productId)
                    ->where('estado', 'expirada')
                    ->sum('cantidad');
                $hasUntimelyReservation = $reservations
                    ->where('producto_id', $productId)
                    ->where('estado', 'expirada')
                    ->contains(fn (Reserva $reservation) => !$sale?->comprobantes()
                        ->where('fecha_envio', '<=', $reservation->expires_at)
                        ->exists());

                if (
                    $expiredQuantity > 0
                    && (!$sale || $hasUntimelyReservation || $product->stock_disponible < $expiredQuantity)
                ) {
                    throw ValidationException::withMessages([
                        'comprobante' => 'No hay stock disponible para reactivar todas las reservas de esta venta.',
                    ]);
                }
                if ($product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'comprobante' => 'No hay unidades suficientes para confirmar esta venta.',
                    ]);
                }
            }

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);
                $productReservations = $reservations->where('producto_id', $productId);
                $expiredQuantity = $productReservations->where('estado', 'expirada')->sum('cantidad');
                if ($expiredQuantity > 0) {
                    $product->increment('stock_reservado', $expiredQuantity);
                    $productReservations->where('estado', 'expirada')->each(
                        fn (Reserva $reservation) => $reservation->update(['estado' => 'pendiente'])
                    );
                }

                if ($product->stock_reservado < $quantity) {
                    throw new \RuntimeException('La venta no tiene suficiente stock reservado.');
                }

                $itemQuery = ProductoItem::where('producto_id', $productId)
                    ->where('estado', 'disponible')
                    ->orderBy('id')
                    ->lockForUpdate();
                if ($itemIds && $quantities->count() === 1 && $quantity === 1) {
                    $items = $itemQuery->whereKey($itemIds[0])->get();
                } else {
                    $items = $itemQuery->limit($quantity)->get();
                }
                if ($items->count() !== $quantity) {
                    throw ValidationException::withMessages([
                        'comprobante' => 'No hay unidades serializadas disponibles para confirmar esta venta.',
                    ]);
                }

                $unitCost = $items->first()?->costo_unitario;
                if ($unitCost === null) {
                    $unitCost = Kardex::where('producto_id', $productId)
                        ->where('tipo_movimiento', 'entrada')
                        ->whereNotNull('costo_movimiento')
                        ->orderByDesc('fecha')
                        ->orderByDesc('id')
                        ->value('costo_movimiento');
                }

                $product->decrement('stock', $quantity);
                $product->decrement('stock_reservado', $quantity);
                $items->each(fn (ProductoItem $item) => $item->update([
                    'estado' => 'vendido',
                    'venta_id' => $sale?->id,
                ]));
                $productReservations->each(fn (Reserva $reservation) => $reservation->update(['estado' => 'confirmada']));

                if ($sale !== null) {
                    $detail = $sale->detalles()->where('producto_id', $productId)->first();
                    if ($detail) {
                        $detail->update(['cantidad' => $quantity, 'costo_unitario' => $unitCost]);
                    } else {
                        DetalleVenta::create([
                            'venta_id' => $sale->id,
                            'producto_id' => $product->id,
                            'descripcion' => $product->nombre,
                            'cantidad' => $quantity,
                            'precio_unitario' => $product->precio,
                            'costo_unitario' => $unitCost,
                        ]);
                    }
                }

                Kardex::create([
                    'producto_id' => $productId,
                    'fecha' => now(),
                    'tipo_movimiento' => 'salida',
                    'cantidad_movimiento' => $quantity,
                    'costo_movimiento' => $unitCost,
                    'venta_id' => $sale?->id,
                ]);
            }

            if ($sale !== null) {
                $sale->update(['estado' => 'confirmada']);
                HistorialVenta::create([
                    'venta_id' => $sale->id,
                    'id_usuario' => auth()->id(),
                    'accion' => 'venta_confirmada',
                    'descripcion' => 'Venta confirmada y unidades descontadas del inventario.',
                ]);
            }

            return true;
        });
    }

    public function restoreReservationForSale(int $reservaId, int $ventaId): void
    {
        DB::transaction(function () use ($reservaId, $ventaId): void {
            $sale = Venta::whereKey($ventaId)->lockForUpdate()->firstOrFail();
            $reservations = $sale->reservas()
                ->orderBy('producto_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if (
                $sale->estado !== 'borrador'
                || !$reservations->contains('id', $reservaId)
            ) {
                throw ValidationException::withMessages([
                    'comprobante' => 'Esta compra ya no puede continuar.',
                ]);
            }

            $expiredReservations = $reservations->where('estado', 'expirada');
            if ($expiredReservations->isEmpty()) {
                if ($reservations->contains(fn (Reserva $reservation) => $reservation->estado !== 'pendiente')) {
                    throw ValidationException::withMessages([
                        'comprobante' => 'Esta compra ya no puede continuar.',
                    ]);
                }
                return;
            }

            if ($expiredReservations->contains(fn (Reserva $reservation) => !$sale->comprobantes()
                ->where('fecha_envio', '<=', $reservation->expires_at)
                ->exists())) {
                throw ValidationException::withMessages([
                    'comprobante' => 'La reserva venció antes de recibir un comprobante.',
                ]);
            }

            $quantities = $expiredReservations->groupBy('producto_id')
                ->map(fn ($productReservations) => $productReservations->sum('cantidad'));
            $products = Producto::whereIn('id', $quantities->keys())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($quantities as $productId => $quantity) {
                if ($products->get($productId)->stock_disponible < $quantity) {
                    throw ValidationException::withMessages([
                        'comprobante' => 'El producto ya no tiene stock disponible para continuar esta compra.',
                    ]);
                }
            }

            foreach ($quantities as $productId => $quantity) {
                $products->get($productId)->increment('stock_reservado', $quantity);
            }
            $expiredReservations->each(fn (Reserva $reservation) => $reservation->update(['estado' => 'pendiente']));
        });
    }

    /**
     * Release an expired reservation.
     */
    public function releaseReservation(int $reservaId)
    {
        return DB::transaction(function () use ($reservaId) {
            $reservationSnapshot = Reserva::whereKey($reservaId)->firstOrFail();
            if ($reservationSnapshot->venta_id !== null) {
                $sale = Venta::whereKey($reservationSnapshot->venta_id)->lockForUpdate()->firstOrFail();
                $reserva = Reserva::whereKey($reservaId)->lockForUpdate()->firstOrFail();
                $product = Producto::whereKey($reserva->producto_id)->lockForUpdate()->firstOrFail();
            } else {
                $sale = null;
                $product = Producto::whereKey($reservationSnapshot->producto_id)->lockForUpdate()->firstOrFail();
                $reserva = Reserva::whereKey($reservaId)->lockForUpdate()->firstOrFail();
            }

            if ($reserva->estado === 'pendiente') {
                if ($reserva->expires_at->isFuture()) {
                    throw new \LogicException('No se puede liberar una reserva antes de su vencimiento.');
                }

                if (
                    $sale?->estado === 'borrador'
                    && $sale->comprobantes()->where('fecha_envio', '<=', $reserva->expires_at)->exists()
                ) {
                    return false;
                }

                $wasHoldingStock = $reserva->holdsStock();
                if ($wasHoldingStock) {
                    $this->decrementReservedStock($product, $reserva);
                }
                $reserva->update(['estado' => 'expirada']);
                if ($sale === null && $reserva->isWhatsAppRequest()) {
                    $reserva->user?->notify(new WhatsAppReservationUpdated(
                        $wasHoldingStock
                            ? "El apartado #{$reserva->id} venció. Las unidades volvieron al stock disponible."
                            : "La solicitud WhatsApp #{$reserva->id} venció sin apartar stock.",
                        route('cliente.reservas.index'),
                        $reserva->id,
                        'reserva_whatsapp_vencida'
                    ));
                }
                if ($sale !== null) {
                    HistorialVenta::create([
                        'venta_id' => $sale->id,
                        'id_usuario' => null,
                        'accion' => 'reserva_liberada',
                        'descripcion' => "Reserva vencida liberada: {$reserva->cantidad} unidad(es) de {$product->nombre}.",
                    ]);
                }

                if ($sale?->estado === 'borrador') {
                    $sale->update([
                        'estado' => 'anulada',
                        'anulado_at' => now(),
                        'motivo_anulacion' => 'reserva_vencida',
                        'observaciones_anulacion' => 'La reserva venció sin recibir un comprobante dentro del plazo inicial.',
                        'reembolso_estado' => 'no_aplica',
                    ]);
                    $sale->comprobantes()
                        ->where('estado', 'pendiente')
                        ->update([
                            'estado' => 'rechazado',
                            'motivo_rechazo' => 'La venta fue anulada porque venció el plazo de reserva sin un comprobante oportuno.',
                        ]);
                    HistorialVenta::create([
                        'venta_id' => $sale->id,
                        'id_usuario' => null,
                        'accion' => 'venta_anulada',
                        'descripcion' => 'Venta anulada automáticamente por vencimiento de reserva sin comprobante oportuno.',
                    ]);

                    $sale->loadMissing('cliente.user');
                    $sale->cliente?->user?->notify(new CompraActualizada(
                        "Tu compra #{$sale->id} fue anulada porque venció el plazo de reserva. El stock quedó disponible nuevamente.",
                        route('cliente.compras.index'),
                        $sale->id,
                        'compra_vencida'
                    ));
                }
            }

            return true;
        });
    }
}
