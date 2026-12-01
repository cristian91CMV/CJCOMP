<?php

namespace App\Http\Controllers;

use App\Models\Reserva;
use App\Models\User;
use App\Notifications\WhatsAppReservationUpdated;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class WhatsAppReservationController extends Controller
{
    public function customerIndex(Request $request, InventoryService $inventoryService)
    {
        $expiredProductIds = Reserva::where('user_id', $request->user()->id)
            ->whereNull('venta_id')
            ->where('estado', 'pendiente')
            ->where('expires_at', '<=', now())
            ->distinct()
            ->pluck('producto_id');

        foreach ($expiredProductIds as $productId) {
            $inventoryService->releaseExpiredReservationsForProduct((int) $productId);
        }

        $reservations = Reserva::with(['producto', 'confirmedBy', 'cancelledBy'])
            ->where('user_id', $request->user()->id)
            ->whereNull('venta_id')
            ->latest()
            ->paginate(15);

        return view('cliente.reservas-whatsapp', compact('reservations'));
    }

    public function cancelForCustomer(
        Request $request,
        Reserva $reserva,
        InventoryService $inventoryService
    ) {
        abort_unless($reserva->isWhatsAppRequest(), 404);

        $cancelled = $inventoryService->cancelWhatsAppReservation(
            $reserva->id,
            $request->user()->id,
            $request->user()->id
        );

        if ($cancelled) {
            User::whereHas('roles', fn ($query) => $query->where('name', 'admin'))
                ->get()
                ->each(fn (User $admin) => $admin->notify(new WhatsAppReservationUpdated(
                    "El cliente canceló la solicitud WhatsApp #{$reserva->id}.",
                    route('admin.reservas.whatsapp.index'),
                    $reserva->id,
                    'reserva_whatsapp_cancelada'
                )));
        }

        return back()->with(
            $cancelled ? 'success' : 'error',
            $cancelled
                ? 'La solicitud se canceló y, si tenía unidades apartadas, el stock quedó disponible.'
                : 'La solicitud ya estaba vencida, cancelada o cerrada.'
        );
    }

    public function adminIndex(InventoryService $inventoryService)
    {
        $expiredProductIds = Reserva::whereNull('venta_id')
            ->where('estado', 'pendiente')
            ->where('expires_at', '<=', now())
            ->distinct()
            ->pluck('producto_id');

        foreach ($expiredProductIds as $productId) {
            $inventoryService->releaseExpiredReservationsForProduct((int) $productId);
        }

        $pendingRequests = Reserva::with(['producto', 'user.cliente'])
            ->whereNull('venta_id')
            ->where('estado', 'pendiente')
            ->whereNull('whatsapp_confirmed_at')
            ->whereNull('cancelled_at')
            ->where('expires_at', '>', now())
            ->orderBy('created_at')
            ->paginate(20, ['*'], 'solicitudes');

        $activeReservations = Reserva::with(['producto', 'user', 'confirmedBy'])
            ->whereNull('venta_id')
            ->where('estado', 'pendiente')
            ->whereNotNull('whatsapp_confirmed_at')
            ->whereNull('cancelled_at')
            ->where('expires_at', '>', now())
            ->orderBy('expires_at')
            ->paginate(20, ['*'], 'confirmadas');

        return view('admin.comercial.reservas-whatsapp', compact(
            'pendingRequests',
            'activeReservations'
        ));
    }

    public function confirm(
        Request $request,
        Reserva $reserva,
        InventoryService $inventoryService
    ) {
        abort_unless($reserva->isWhatsAppRequest(), 404);

        if (
            $reserva->whatsapp_confirmed_at !== null
            && $reserva->estado === 'pendiente'
            && $reserva->cancelled_at === null
            && $reserva->expires_at->isFuture()
        ) {
            return back()->with(
                'success',
                "La solicitud #{$reserva->id} ya estaba confirmada; el plazo no se reinici?. Vence el "
                    . $reserva->expires_at->format('d/m/Y H:i') . '.'
            );
        }

        $confirmedReservation = $inventoryService->confirmWhatsAppReservation(
            $reserva->id,
            $request->user()->id
        );

        if ($confirmedReservation === null) {
            $reserva->refresh();
            if (
                $reserva->whatsapp_confirmed_at === null
                && $reserva->estado === 'expirada'
                && $reserva->cancelled_at === null
            ) {
                $reserva->user?->notify(new WhatsAppReservationUpdated(
                    "La solicitud WhatsApp #{$reserva->id} venció o ya no tenía stock suficiente; no se apartaron unidades.",
                    route('cliente.reservas.index'),
                    $reserva->id,
                    'reserva_whatsapp_no_disponible'
                ));
            }

            return back()->with(
                'error',
                'No se confirmó: la solicitud venció, se canceló, ya se confirmó o ya no hay stock disponible.'
            );
        }

        $confirmedReservation->user?->notify(new WhatsAppReservationUpdated(
            "Tu solicitud #{$confirmedReservation->id} fue confirmada. El producto quedó apartado hasta "
                . $confirmedReservation->expires_at->format('d/m/Y H:i') . '.',
            route('cliente.reservas.index'),
            $confirmedReservation->id,
            'reserva_whatsapp_confirmada'
        ));

        return back()->with('success', "Solicitud #{$confirmedReservation->id} confirmada por 24 horas.");
    }

    public function cancelForAdmin(
        Request $request,
        Reserva $reserva,
        InventoryService $inventoryService
    ) {
        abort_unless($reserva->isWhatsAppRequest(), 404);

        $cancelled = $inventoryService->cancelWhatsAppReservation(
            $reserva->id,
            $request->user()->id
        );

        if ($cancelled) {
            $reserva->user?->notify(new WhatsAppReservationUpdated(
                "La solicitud de reserva #{$reserva->id} fue cerrada por CJCOMP.",
                route('cliente.reservas.index'),
                $reserva->id,
                'reserva_whatsapp_cancelada'
            ));
        }

        return back()->with(
            $cancelled ? 'success' : 'error',
            $cancelled
                ? "Solicitud #{$reserva->id} cerrada y stock liberado, si estaba apartado."
                : 'La solicitud ya estaba vencida, cancelada o cerrada.'
        );
    }
}
