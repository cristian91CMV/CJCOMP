@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')
    @include('components.whatsapp-reservations-styles')

    <section class="container py-3 py-md-4 wa-reservations">
        <header class="wa-reservations__hero mb-4 mb-md-5">
            <div class="wa-reservations__hero-content">
                <span class="wa-reservations__eyebrow"><i class="bi bi-whatsapp"></i> Inventario y atención</span>
                <h1>Reservas por WhatsApp</h1>
                <p>
                    Revisa el código en el chat antes de confirmar. La solicitud inicial no retiene inventario;
                    al confirmarla, el stock queda apartado por 24 horas.
                </p>
                <div class="wa-reservations__summary" aria-label="Resumen de reservas activas">
                    <div class="wa-reservations__summary-card">
                        <span class="wa-reservations__summary-value">{{ $pendingRequests->total() }}</span>
                        <span class="wa-reservations__summary-label">Esperan contacto</span>
                    </div>
                    <div class="wa-reservations__summary-card">
                        <span class="wa-reservations__summary-value">{{ $activeReservations->total() }}</span>
                        <span class="wa-reservations__summary-label">Retienen stock</span>
                    </div>
                </div>
            </div>
        </header>

        @if (session('success'))
            <div class="alert alert-success wa-reservations__alert" role="status">
                <i class="bi bi-check-circle-fill mr-2" aria-hidden="true"></i>{{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-warning wa-reservations__alert" role="status">
                <i class="bi bi-exclamation-circle-fill mr-2" aria-hidden="true"></i>{{ session('error') }}
            </div>
        @endif

        <section class="wa-reservations__section mb-4" aria-labelledby="wa-pending-title">
            <header class="wa-reservations__section-head">
                <div>
                    <h2 class="wa-reservations__section-title" id="wa-pending-title">
                        <i class="bi bi-chat-dots" aria-hidden="true"></i> Solicitudes pendientes de contacto
                    </h2>
                    <p class="wa-reservations__section-note">No retienen stock y vencen una hora después de ser creadas.</p>
                </div>
                <span class="wa-reservation-status wa-reservation-status--waiting">
                    {{ $pendingRequests->total() }} pendientes
                </span>
            </header>

            <div>
                @forelse ($pendingRequests as $reserva)
                    <article class="wa-reservation-row">
                        <div>
                            <span class="wa-reservation-code"><i class="bi bi-hash" aria-hidden="true"></i> {{ $reserva->id }}</span>
                            <h3 class="wa-reservation-row__title">
                                {{ $reserva->producto?->nombre ?? 'Producto eliminado' }}
                                @if ($reserva->producto?->marca)
                                    <span class="font-weight-normal text-muted">· {{ $reserva->producto->marca }}</span>
                                @endif
                            </h3>
                            <div class="wa-reservation-row__detail">
                                <i class="bi bi-box-seam mr-1" aria-hidden="true"></i>{{ $reserva->cantidad }} unidad(es)
                                <span class="mx-1">·</span>
                                Stock disponible: <strong>{{ $reserva->producto?->stock_disponible ?? 0 }}</strong>
                            </div>
                            <div class="wa-reservation-row__detail">
                                <i class="bi bi-clock mr-1" aria-hidden="true"></i>
                                Solicitada {{ $reserva->created_at->format('d/m/Y H:i') }} · vence {{ $reserva->expires_at->format('d/m/Y H:i') }}
                            </div>
                        </div>

                        <div>
                            <div class="wa-reservation-row__detail font-weight-bold text-dark">
                                <i class="bi bi-person mr-1" aria-hidden="true"></i>
                                {{ $reserva->user?->name ?? 'Cliente eliminado' }}
                            </div>
                            <div class="wa-reservation-row__detail">
                                {{ $reserva->user?->email ?? 'Sin correo registrado' }}
                            </div>
                            <div class="wa-reservation-row__detail">
                                <i class="bi bi-telephone mr-1" aria-hidden="true"></i>
                                {{ $reserva->user?->cliente?->telefono ?: 'Teléfono no registrado' }}
                            </div>
                        </div>

                        <div class="wa-reservation-row__actions">
                            <form method="POST" action="{{ route('admin.reservas.whatsapp.confirm', $reserva) }}"
                                data-swal-confirm="El producto quedará apartado por 24 horas. Confirma solo después de verificar el código recibido por WhatsApp."
                                data-swal-title="¿Confirmar solicitud #{{ $reserva->id }}?"
                                data-swal-button="Confirmar por 24 h"
                                data-swal-icon="question">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="wa-action-button wa-action-button--confirm">
                                    <i class="bi bi-check-circle" aria-hidden="true"></i> Confirmar por 24 h
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.reservas.whatsapp.cancel', $reserva) }}"
                                data-swal-confirm="La solicitud de contacto se cerrará. No se apartó stock."
                                data-swal-title="¿Cerrar solicitud #{{ $reserva->id }}?"
                                data-swal-button="Cerrar solicitud"
                                data-swal-icon="warning">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="wa-action-button wa-action-button--cancel">
                                    <i class="bi bi-x-lg" aria-hidden="true"></i> Cerrar
                                </button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="wa-reservations__empty">
                        <span class="wa-reservations__empty-icon" aria-hidden="true"><i class="bi bi-chat-square-check"></i></span>
                        <h2>No hay solicitudes pendientes</h2>
                        <p>Cuando un cliente solicite un producto, aparecerá aquí con un código para encontrarlo en WhatsApp.</p>
                    </div>
                @endforelse
            </div>
            @if ($pendingRequests->hasPages())
                <div class="p-3 border-top d-flex justify-content-center">{{ $pendingRequests->links() }}</div>
            @endif
        </section>

        <section class="wa-reservations__section" aria-labelledby="wa-active-title">
            <header class="wa-reservations__section-head">
                <div>
                    <h2 class="wa-reservations__section-title" id="wa-active-title">
                        <i class="bi bi-box-seam" aria-hidden="true"></i> Stock apartado actualmente
                    </h2>
                    <p class="wa-reservations__section-note">Estas unidades no están disponibles para otras compras mientras el plazo siga activo.</p>
                </div>
                <span class="wa-reservation-status wa-reservation-status--confirmed">
                    {{ $activeReservations->total() }} activas
                </span>
            </header>

            <div>
                @forelse ($activeReservations as $reserva)
                    <article class="wa-reservation-row">
                        <div>
                            <span class="wa-reservation-code"><i class="bi bi-hash" aria-hidden="true"></i> {{ $reserva->id }}</span>
                            <h3 class="wa-reservation-row__title">
                                {{ $reserva->producto?->nombre ?? 'Producto eliminado' }}
                                @if ($reserva->producto?->marca)
                                    <span class="font-weight-normal text-muted">· {{ $reserva->producto->marca }}</span>
                                @endif
                            </h3>
                            <div class="wa-reservation-row__detail">
                                <i class="bi bi-box-seam mr-1" aria-hidden="true"></i>
                                {{ $reserva->cantidad }} unidad(es) apartada(s)
                            </div>
                        </div>

                        <div>
                            <div class="wa-reservation-row__detail font-weight-bold text-dark">
                                <i class="bi bi-person mr-1" aria-hidden="true"></i>
                                {{ $reserva->user?->name ?? 'Cliente eliminado' }}
                            </div>
                            <div class="wa-reservation-row__detail">
                                Confirmada {{ $reserva->whatsapp_confirmed_at->format('d/m/Y H:i') }}
                            </div>
                            <div class="wa-reservation-row__detail text-success font-weight-bold">
                                Vence {{ $reserva->expires_at->format('d/m/Y H:i') }}
                            </div>
                        </div>

                        <div class="wa-reservation-row__actions">
                            <form method="POST" action="{{ route('admin.reservas.whatsapp.cancel', $reserva) }}"
                                data-swal-confirm="Las unidades apartadas volverán al stock disponible. Esta acción no se puede deshacer."
                                data-swal-title="¿Cancelar apartado #{{ $reserva->id }}?"
                                data-swal-button="Liberar stock"
                                data-swal-icon="warning">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="wa-action-button wa-action-button--cancel">
                                    <i class="bi bi-box-arrow-up" aria-hidden="true"></i> Liberar stock
                                </button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="wa-reservations__empty">
                        <span class="wa-reservations__empty-icon" aria-hidden="true"><i class="bi bi-box"></i></span>
                        <h2>No hay stock apartado por WhatsApp</h2>
                        <p>Las solicitudes que confirmes aparecerán aquí mientras el plazo de 24 horas esté activo.</p>
                    </div>
                @endforelse
            </div>
            @if ($activeReservations->hasPages())
                <div class="p-3 border-top d-flex justify-content-center">{{ $activeReservations->links() }}</div>
            @endif
        </section>
    </section>
@endsection

@section('js')
    <script src="{{ asset('assets/js/reservas-whatsapp.js') }}"></script>
@endsection
