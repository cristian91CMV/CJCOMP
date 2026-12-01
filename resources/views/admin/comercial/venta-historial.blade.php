@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')
    <style>
        .sale-history-timeline {
            border-left: 2px solid #dbe3ec;
            margin-left: 1.15rem;
            padding-left: 1.75rem;
        }

        .sale-history-event {
            position: relative;
        }

        .sale-history-marker {
            align-items: center;
            border: 3px solid #fff;
            border-radius: 50%;
            box-shadow: 0 0 0 1px #dbe3ec;
            display: flex;
            height: 2.25rem;
            justify-content: center;
            left: -2.95rem;
            position: absolute;
            top: 1rem;
            width: 2.25rem;
        }

        .sale-history-description {
            color: #334155;
            font-size: 1rem;
            line-height: 1.6;
            overflow-wrap: anywhere;
            white-space: pre-line;
        }

        @media (max-width: 575.98px) {
            .sale-history-timeline {
                margin-left: .75rem;
                padding-left: 1.35rem;
            }

            .sale-history-marker {
                left: -2.45rem;
            }
        }
    </style>

    <section class="container py-4 py-md-5">
        <div class="d-flex justify-content-between align-items-start flex-wrap mb-4">
            <div class="mb-3">
                <span class="text-uppercase text-muted font-weight-bold small">Auditoría de operación</span>
                <h1 class="h3 text-dark font-weight-bold mb-1">Historial de venta #{{ $venta->id }}</h1>
                <p class="text-secondary mb-0">
                    {{ $venta->cliente?->user?->name ?? 'Cliente sin vínculo' }}
                    <span class="mx-1">·</span>
                    {{ $venta->fecha?->format('d/m/Y H:i') ?? 'Fecha no disponible' }}
                </p>
            </div>
            <a href="{{ route('admin.ventas.show', $venta) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left mr-1"></i> Volver al detalle
            </a>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
                <h2 class="h5 text-dark font-weight-bold mb-0">
                    <i class="bi bi-clock-history text-info mr-2"></i>Actividad registrada
                </h2>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="sale-history-timeline">
                    @forelse ($venta->historial->sortByDesc('fecha') as $evento)
                        @php
                            [$eventColor, $eventIcon] = match ($evento->accion) {
                                'venta_creada' => ['primary', 'bi-cart-plus'],
                                'comprobante_enviado' => ['info', 'bi-file-earmark-arrow-up'],
                                'comprobante_aprobado', 'venta_confirmada', 'venta_entregada' => ['success', 'bi-check2-circle'],
                                'comprobante_rechazado' => ['danger', 'bi-x-circle'],
                                'venta_modificada' => ['warning', 'bi-pencil-square'],
                                'venta_anulada' => ['danger', 'bi-slash-circle'],
                                'reserva_liberada' => ['secondary', 'bi-box-arrow-up'],
                                'venta_devuelta' => ['warning', 'bi-arrow-return-left'],
                                'reembolso_procesado' => ['success', 'bi-cash-coin'],
                                default => ['secondary', 'bi-activity'],
                            };
                            $eventTitle = ucfirst(str_replace('_', ' ', $evento->accion));
                        @endphp
                        <article class="sale-history-event card border shadow-sm mb-3">
                            <span class="sale-history-marker bg-{{ $eventColor }} text-white" aria-hidden="true">
                                <i class="bi {{ $eventIcon }}"></i>
                            </span>
                            <div class="card-body p-3 p-md-4">
                                <div class="d-flex justify-content-between align-items-start flex-wrap mb-2">
                                    <h3 class="h6 text-dark font-weight-bold mb-2 mr-3">{{ $eventTitle }}</h3>
                                    <time class="badge badge-light border text-secondary px-2 py-2"
                                        datetime="{{ $evento->fecha?->toIso8601String() }}">
                                        <i class="bi bi-calendar3 mr-1"></i>
                                        {{ $evento->fecha?->format('d/m/Y H:i:s') ?? 'Fecha no disponible' }}
                                    </time>
                                </div>
                                <p class="sale-history-description mb-3">{{ $evento->descripcion }}</p>
                                <div class="text-secondary">
                                    <i class="bi bi-person-circle text-info mr-1"></i>
                                    <span class="font-weight-bold">Responsable:</span>
                                    {{ $evento->usuario?->name ?? 'Proceso automático' }}
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="alert alert-light border text-secondary mb-0" role="status">
                            <i class="bi bi-info-circle text-info mr-2"></i>
                            Todavía no hay eventos registrados para esta venta.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
@endsection
