@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')
    @include('components.whatsapp-reservations-styles')

    <section class="container py-3 py-md-4 wa-reservations">
        <header class="wa-reservations__hero mb-4 mb-md-5">
            <div class="wa-reservations__hero-content d-flex flex-column flex-md-row align-items-md-center justify-content-between">
                <div class="mb-3 mb-md-0 pr-md-4">
                    <span class="wa-reservations__eyebrow"><i class="bi bi-whatsapp"></i> Reservas por WhatsApp</span>
                    <h1>Mis reservas</h1>
                    <p>
                        Sigue cada solicitud desde que escribes a CJCOMP hasta que tu producto queda apartado.
                        Cuando confirmamos el código recibido, el stock se reserva por 24 horas.
                    </p>
                </div>
                <a href="{{ route('public.productos') }}" class="wa-reservations__hero-link flex-shrink-0">
                    <i class="bi bi-grid"></i> Ver productos
                </a>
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

        @if ($reservations->isNotEmpty())
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
                <div>
                    <h2 class="h5 text-dark font-weight-bold mb-1">Actividad reciente</h2>
                    <p class="text-muted small mb-0">Las solicitudes pendientes no apartan unidades hasta que CJCOMP las confirme.</p>
                </div>
                <span class="badge badge-light border text-dark px-3 py-2 mt-2 mt-sm-0">
                    {{ $reservations->total() }} {{ $reservations->total() === 1 ? 'solicitud' : 'solicitudes' }}
                </span>
            </div>
        @endif

        <div class="row">
            @forelse ($reservations as $reserva)
                @php
                    $cancelled = $reserva->cancelled_at !== null;
                    $expired = $reserva->estado === 'expirada' || $reserva->expires_at->isPast();
                    $awaiting = !$cancelled && !$expired && $reserva->whatsapp_confirmed_at === null;
                    $active = !$cancelled && !$expired && $reserva->whatsapp_confirmed_at !== null;
                    $statusClass = $cancelled ? 'cancelled' : ($expired ? 'expired' : ($active ? 'confirmed' : 'waiting'));
                @endphp
                <div class="col-12 col-lg-6 mb-3 mb-md-4">
                    <article class="wa-reservation-card wa-reservation-card--{{ $statusClass }}">
                        <div class="wa-reservation-card__body">
                            <header class="wa-reservation-card__heading">
                                <div class="min-w-0">
                                    <span class="wa-reservation-code"><i class="bi bi-hash" aria-hidden="true"></i> {{ $reserva->id }}</span>
                                    <h3 class="wa-reservation-card__title">
                                        {{ $reserva->producto?->nombre ?? 'Producto no disponible' }}
                                    </h3>
                                    @if ($reserva->producto?->marca)
                                        <span class="wa-reservation-card__brand">{{ $reserva->producto->marca }}</span>
                                    @endif
                                </div>

                                @if ($cancelled)
                                    <span class="wa-reservation-status wa-reservation-status--cancelled">
                                        <i class="bi bi-x-circle" aria-hidden="true"></i> Cancelada
                                    </span>
                                @elseif ($expired)
                                    <span class="wa-reservation-status wa-reservation-status--expired">
                                        <i class="bi bi-clock-history" aria-hidden="true"></i> Vencida
                                    </span>
                                @elseif ($active)
                                    <span class="wa-reservation-status wa-reservation-status--confirmed">
                                        <i class="bi bi-check-circle" aria-hidden="true"></i> Confirmada
                                    </span>
                                @else
                                    <span class="wa-reservation-status wa-reservation-status--waiting">
                                        <i class="bi bi-chat-dots" aria-hidden="true"></i> En espera
                                    </span>
                                @endif
                            </header>

                            <div class="wa-reservation-meta">
                                <span><i class="bi bi-box-seam" aria-hidden="true"></i> Cantidad: <strong>{{ $reserva->cantidad }}</strong></span>
                                <span><i class="bi bi-calendar3" aria-hidden="true"></i> Creada {{ $reserva->created_at->format('d/m/Y H:i') }}</span>
                            </div>

                            @if ($awaiting)
                                <div class="wa-reservation-state" role="status">
                                    <strong>Falta enviar el mensaje.</strong> Comparte el código
                                    <strong>#{{ $reserva->id }}</strong> por WhatsApp. Aún no se ha apartado stock.
                                    Esta solicitud vence el {{ $reserva->expires_at->format('d/m/Y H:i') }}.
                                </div>

                                <div class="wa-reservation-actions">
                                    @if ($reserva->producto)
                                        @php
                                            $whatsappPhone = preg_replace('/\D+/', '', (string) config('company.whatsapp'));
                                            $whatsappMessage = 'Hola, quiero continuar con mi solicitud CJCOMP #'.$reserva->id
                                                .' para '.$reserva->producto->nombre.'.';
                                        @endphp
                                        <a class="wa-action-button wa-action-button--whatsapp"
                                            href="https://wa.me/{{ $whatsappPhone }}?text={{ rawurlencode($whatsappMessage) }}"
                                            target="_blank" rel="noopener noreferrer">
                                            <i class="bi bi-whatsapp" aria-hidden="true"></i> Continuar en WhatsApp
                                        </a>
                                    @endif
                                    <form method="POST" action="{{ route('cliente.reservas.cancel', $reserva) }}"
                                        data-swal-confirm="La solicitud se cancelará. Si CJCOMP ya había apartado stock, las unidades volverán al inventario disponible."
                                        data-swal-title="¿Cancelar solicitud #{{ $reserva->id }}?"
                                        data-swal-button="Cancelar solicitud"
                                        data-swal-icon="warning">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="wa-action-button wa-action-button--cancel">
                                            <i class="bi bi-x-lg" aria-hidden="true"></i> Cancelar solicitud
                                        </button>
                                    </form>
                                </div>
                            @elseif ($active)
                                <div class="wa-reservation-state wa-reservation-state--confirmed" role="status">
                                    <strong><i class="bi bi-check-circle-fill mr-1" aria-hidden="true"></i> CJCOMP confirmó tu solicitud.</strong>
                                    El stock está apartado hasta
                                    <strong>{{ $reserva->expires_at->format('d/m/Y H:i') }}</strong>.
                                    @if ($reserva->confirmedBy)
                                        <span class="d-block mt-1 small">Atendido por {{ $reserva->confirmedBy->name }}.</span>
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('cliente.reservas.cancel', $reserva) }}"
                                    data-swal-confirm="El apartado se cancelará y las unidades volverán al stock disponible. Esta acción no se puede deshacer."
                                    data-swal-title="¿Cancelar apartado #{{ $reserva->id }}?"
                                    data-swal-button="Cancelar y liberar stock"
                                    data-swal-icon="warning">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="wa-action-button wa-action-button--cancel">
                                        <i class="bi bi-box-arrow-up" aria-hidden="true"></i> Cancelar y liberar stock
                                    </button>
                                </form>
                            @elseif ($cancelled)
                                <div class="wa-reservation-state wa-reservation-state--cancelled" role="status">
                                    <strong>Solicitud cancelada.</strong> Se cerró el {{ $reserva->cancelled_at->format('d/m/Y H:i') }}.
                                    Las unidades, si estaban apartadas, quedaron disponibles.
                                </div>
                            @else
                                <div class="wa-reservation-state wa-reservation-state--expired" role="status">
                                    <strong>El plazo terminó.</strong> La solicitud venció el {{ $reserva->expires_at->format('d/m/Y H:i') }}
                                    y el stock vuelve a estar disponible.
                                </div>
                            @endif
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="wa-reservations__section wa-reservations__empty">
                        <span class="wa-reservations__empty-icon" aria-hidden="true"><i class="bi bi-whatsapp"></i></span>
                        <h2>Todavía no tienes solicitudes</h2>
                        <p>Cuando pidas un producto por WhatsApp, aquí podrás continuar el chat, consultar la confirmación o cancelar el apartado.</p>
                        <a href="{{ route('public.productos') }}" class="wa-action-button wa-action-button--confirm">
                            <i class="bi bi-grid" aria-hidden="true"></i> Explorar productos
                        </a>
                    </div>
                </div>
            @endforelse
        </div>

        @if ($reservations->hasPages())
            <nav aria-label="Paginación de reservas" class="d-flex justify-content-center">
                {{ $reservations->links() }}
            </nav>
        @endif
    </section>
@endsection

@section('js')
    <script src="{{ asset('assets/js/reservas-whatsapp.js') }}"></script>
@endsection
