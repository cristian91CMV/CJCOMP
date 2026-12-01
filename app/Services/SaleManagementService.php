<?php

namespace App\Services;

use App\Models\DetalleVenta;
use App\Models\HistorialVenta;
use App\Models\Kardex;
use App\Models\Producto;
use App\Models\ProductoItem;
use App\Models\Reserva;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleManagementService
{
    public function edit(Venta $sale, array $data): void
    {
        DB::transaction(function () use ($sale, $data): void {
            $sale = Venta::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if ($sale->estado !== 'borrador') {
                throw ValidationException::withMessages([
                    'venta' => 'Solo se pueden editar ventas pendientes de aprobación.',
                ]);
            }

            $oldDetails = $sale->detalles()->get(['producto_id', 'descripcion', 'cantidad', 'precio_unitario']);
            $oldObservations = $sale->observaciones;
            $details = collect($data['detalles'])->keyBy('producto_id');
            $reservations = $sale->reservas()->orderBy('producto_id')->lockForUpdate()->get()->keyBy('producto_id');
            $productIds = $details->keys()
                ->merge($sale->detalles()->pluck('producto_id'))
                ->merge($reservations->keys())
                ->filter()
                ->unique()
                ->sort()
                ->values();
            $products = Producto::whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($reservations as $reservation) {
                if ($reservation->estado === 'pendiente') {
                    continue;
                }
                if ($reservation->estado !== 'expirada') {
                    throw ValidationException::withMessages([
                        'venta' => 'No se puede editar una venta con reservas ya consumidas.',
                    ]);
                }
            }

            foreach ($details as $productId => $requested) {
                $product = $products->get($productId);
                $reservation = $reservations->get($productId);
                if (
                    $reservation?->estado === 'expirada'
                    && !$sale->comprobantes()
                        ->where('fecha_envio', '<=', $reservation->expires_at)
                        ->exists()
                ) {
                    throw ValidationException::withMessages([
                        'venta' => 'No se puede reactivar una reserva vencida sin comprobante oportuno.',
                    ]);
                }
                $currentQuantity = $reservation?->estado === 'pendiente' ? $reservation->cantidad : 0;
                $additional = (int) $requested['cantidad'] - $currentQuantity;
                if ($additional > $product->stock_disponible) {
                    throw ValidationException::withMessages([
                        'detalles' => "No hay suficiente stock disponible de {$product->nombre}.",
                    ]);
                }
            }

            foreach ($reservations as $productId => $reservation) {
                if ($details->has($productId)) {
                    continue;
                }
                $product = $products->get($productId);
                if ($reservation->estado === 'pendiente') {
                    $product->decrement('stock_reservado', $reservation->cantidad);
                }
                $reservation->update(['estado' => 'expirada']);
            }

            foreach ($details as $productId => $requested) {
                $product = $products->get($productId);
                $quantity = (int) $requested['cantidad'];
                $reservation = $reservations->get($productId);
                $currentQuantity = $reservation?->estado === 'pendiente' ? $reservation->cantidad : 0;
                $delta = $quantity - $currentQuantity;

                if ($delta > 0) {
                    $product->increment('stock_reservado', $delta);
                } elseif ($delta < 0) {
                    $product->decrement('stock_reservado', abs($delta));
                }

                if ($reservation === null) {
                    $reservation = $sale->reservas()->where('producto_id', $productId)->first();
                }
                if ($reservation === null) {
                    $reservation = Reserva::create([
                        'user_id' => $sale->user_id,
                        'producto_id' => $productId,
                        'venta_id' => $sale->id,
                        'estado' => 'pendiente',
                        'cantidad' => $quantity,
                        'expires_at' => now()->addHours(24),
                    ]);
                } else {
                    $reservation->update([
                        'estado' => 'pendiente',
                        'cantidad' => $quantity,
                        'expires_at' => $reservation->estado === 'expirada'
                            ? now()->addHours(24)
                            : $reservation->expires_at,
                    ]);
                }

                $detail = $sale->detalles()->where('producto_id', $productId)->first();
                if ($detail === null) {
                    $unitCost = ProductoItem::where('producto_id', $productId)
                        ->where('estado', 'disponible')
                        ->orderBy('id')
                        ->value('costo_unitario');
                    $detail = new DetalleVenta([
                        'producto_id' => $productId,
                        'descripcion' => $product->nombre,
                        'cantidad' => $quantity,
                        'precio_unitario' => $product->precio,
                        'costo_unitario' => $unitCost,
                    ]);
                    $sale->detalles()->save($detail);
                }
                $detail->update([
                    'cantidad' => $quantity,
                ]);
            }

            $sale->detalles()
                ->whereNotIn('producto_id', $details->keys())
                ->delete();
            $sale->update(['observaciones' => $data['observaciones'] ?? null]);

            $newDetails = $sale->detalles()->get(['producto_id', 'descripcion', 'cantidad', 'precio_unitario']);
            HistorialVenta::create([
                'venta_id' => $sale->id,
                'id_usuario' => auth()->id(),
                'accion' => 'venta_modificada',
                'descripcion' => 'Detalle antes: '.json_encode($oldDetails, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                    .' Detalle después: '.json_encode($newDetails, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                    .' Observaciones antes: '.($oldObservations ?? '—')
                    .' Observaciones después: '.($data['observaciones'] ?? '—'),
            ]);
        });
    }

    public function cancel(Venta $sale, string $reason, ?string $observations): void
    {
        DB::transaction(function () use ($sale, $reason, $observations): void {
            $sale = Venta::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if (!in_array($sale->estado, ['borrador', 'confirmada'], true)) {
                throw ValidationException::withMessages([
                    'venta' => 'La venta ya fue anulada o no se encuentra en un estado anulable.',
                ]);
            }
            if ($sale->entregada_at !== null) {
                throw ValidationException::withMessages([
                    'venta' => 'La venta ya fue entregada; debe gestionarse mediante una devolución.',
                ]);
            }

            $reservations = $sale->reservas()->orderBy('producto_id')->lockForUpdate()->get();
            $details = $sale->detalles()->orderBy('producto_id')->get();
            $productIds = $details->pluck('producto_id')
                ->merge($reservations->pluck('producto_id'))
                ->filter()
                ->unique()
                ->sort()
                ->values();
            $products = Producto::whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($sale->estado === 'borrador') {
                foreach ($reservations as $reservation) {
                    if ($reservation->estado === 'pendiente') {
                        $product = $products->get($reservation->producto_id);
                        if ($product->stock_reservado < $reservation->cantidad) {
                            throw new \RuntimeException('El inventario reservado no coincide con la reserva de la venta.');
                        }
                        $product->decrement('stock_reservado', $reservation->cantidad);
                        $reservation->update(['estado' => 'expirada']);
                        HistorialVenta::create([
                            'venta_id' => $sale->id,
                            'id_usuario' => auth()->id(),
                            'accion' => 'reserva_liberada',
                            'descripcion' => "Reserva liberada al anular la venta: {$reservation->cantidad} unidad(es) de {$product->nombre}.",
                        ]);
                    } elseif ($reservation->estado !== 'expirada') {
                        throw ValidationException::withMessages([
                            'venta' => 'La reserva ya fue consumida y no puede liberarse como pendiente.',
                        ]);
                    }
                }
            } else {
                if ($details->isEmpty()) {
                    throw ValidationException::withMessages([
                        'venta' => 'No hay detalle de productos para revertir con seguridad.',
                    ]);
                }

                $items = ProductoItem::where('venta_id', $sale->id)
                    ->where('estado', 'vendido')
                    ->orderBy('producto_id')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->groupBy('producto_id');

                foreach ($details as $detail) {
                    $saleItems = $items->get($detail->producto_id, collect());
                    if ($saleItems->count() !== $detail->cantidad) {
                        throw ValidationException::withMessages([
                            'venta' => 'No se puede revertir esta venta con seguridad: no hay trazabilidad completa de las unidades vendidas.',
                        ]);
                    }
                }

                foreach ($details as $detail) {
                    $product = $products->get($detail->producto_id);
                    $product->increment('stock', $detail->cantidad);
                    $items->get($detail->producto_id)->each(fn (ProductoItem $item) => $item->update([
                        'estado' => 'disponible',
                        'venta_id' => null,
                    ]));
                    Kardex::create([
                        'producto_id' => $detail->producto_id,
                        'fecha' => now(),
                        'tipo_movimiento' => 'entrada',
                        'cantidad_movimiento' => $detail->cantidad,
                        'costo_movimiento' => $detail->costo_unitario,
                        'venta_id' => $sale->id,
                    ]);
                }
            }

            $reasonText = $reason === 'otro' ? trim((string) $observations) : $reason;
            $sale->update([
                'estado' => 'anulada',
                'anulado_at' => now(),
                'anulado_por' => auth()->id(),
                'motivo_anulacion' => $reason,
                'observaciones_anulacion' => $observations,
                'reembolso_estado' => $sale->estado === 'confirmada'
                    && $sale->comprobantes()->where('estado', 'aprobado')->exists()
                    ? 'pendiente'
                    : 'no_aplica',
            ]);
            $sale->comprobantes()
                ->where('estado', 'pendiente')
                ->update([
                    'estado' => 'rechazado',
                    'motivo_rechazo' => 'La venta fue anulada: '.$reasonText,
                ]);

            HistorialVenta::create([
                'venta_id' => $sale->id,
                'id_usuario' => auth()->id(),
                'accion' => 'venta_anulada',
                'descripcion' => 'Motivo: '.$reasonText.($observations && $reason !== 'otro' ? ' Observaciones: '.$observations : ''),
            ]);
        });
    }

    public function markDelivered(Venta $sale): void
    {
        DB::transaction(function () use ($sale): void {
            $sale = Venta::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if ($sale->estado !== 'confirmada' || $sale->entregada_at !== null) {
                throw ValidationException::withMessages([
                    'venta' => 'Solo se pueden marcar como entregadas las ventas confirmadas aún no entregadas.',
                ]);
            }

            $sale->update(['entregada_at' => now()]);
            HistorialVenta::create([
                'venta_id' => $sale->id,
                'id_usuario' => auth()->id(),
                'accion' => 'venta_entregada',
                'descripcion' => 'El administrador registró la entrega de la venta.',
            ]);
        });
    }

    public function returnDeliveredSale(Venta $sale, string $observations): void
    {
        DB::transaction(function () use ($sale, $observations): void {
            $sale = Venta::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if (
                $sale->estado !== 'confirmada'
                || $sale->entregada_at === null
                || $sale->devuelta_at !== null
            ) {
                throw ValidationException::withMessages([
                    'venta' => 'Solo se puede registrar una devolución para una venta entregada que aún no haya sido devuelta.',
                ]);
            }

            $details = $sale->detalles()->orderBy('producto_id')->get();
            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'venta' => 'No hay detalle de productos para registrar la devolución.',
                ]);
            }

            $products = Producto::whereIn('id', $details->pluck('producto_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $items = ProductoItem::where('venta_id', $sale->id)
                ->where('estado', 'vendido')
                ->orderBy('producto_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->groupBy('producto_id');

            foreach ($details as $detail) {
                if ($items->get($detail->producto_id, collect())->count() !== $detail->cantidad) {
                    throw ValidationException::withMessages([
                        'venta' => 'No se puede registrar la devolución: falta trazabilidad completa de las unidades entregadas.',
                    ]);
                }
            }

            foreach ($details as $detail) {
                $products->get($detail->producto_id)->increment('stock', $detail->cantidad);
                $items->get($detail->producto_id)->each(fn (ProductoItem $item) => $item->update([
                    'estado' => 'disponible',
                    'venta_id' => null,
                ]));
                Kardex::create([
                    'producto_id' => $detail->producto_id,
                    'fecha' => now(),
                    'tipo_movimiento' => 'entrada',
                    'cantidad_movimiento' => $detail->cantidad,
                    'costo_movimiento' => $detail->costo_unitario,
                    'venta_id' => $sale->id,
                ]);
            }

            $sale->update([
                'devuelta_at' => now(),
                'devuelta_por' => auth()->id(),
                'observaciones_devolucion' => $observations,
                'reembolso_estado' => $sale->comprobantes()->where('estado', 'aprobado')->exists()
                    ? 'pendiente'
                    : 'no_aplica',
            ]);
            HistorialVenta::create([
                'venta_id' => $sale->id,
                'id_usuario' => auth()->id(),
                'accion' => 'venta_devuelta',
                'descripcion' => 'Devolución total registrada. '.$observations,
            ]);
        });
    }

    public function markRefundProcessed(Venta $sale, string $observations): void
    {
        DB::transaction(function () use ($sale, $observations): void {
            $sale = Venta::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if (
                !in_array($sale->estado, ['anulada', 'confirmada'], true)
                || ($sale->estado === 'confirmada' && $sale->devuelta_at === null)
                || $sale->reembolso_estado !== 'pendiente'
            ) {
                throw ValidationException::withMessages([
                    'venta' => 'Esta venta no tiene un reembolso pendiente de registrar.',
                ]);
            }

            $sale->update([
                'reembolso_estado' => 'procesado',
                'reembolso_observaciones' => $observations,
            ]);
            HistorialVenta::create([
                'venta_id' => $sale->id,
                'id_usuario' => auth()->id(),
                'accion' => 'reembolso_procesado',
                'descripcion' => $observations,
            ]);
        });
    }
}
