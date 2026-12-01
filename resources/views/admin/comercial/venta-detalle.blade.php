@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')
    <style>
        .sale-detail-page {
            min-height: 80vh;
            margin: -1rem -0.5rem;
            color: #fff;
        }

        .sale-detail-hero {
            padding: 26px 0 54px;
            background: linear-gradient(125deg, #0f172a 0%, #164e63 100%);
            color: #fff;
        }

        .sale-detail-toolbar,
        .sale-detail-heading,
        .sale-detail-actions,
        .sale-detail-content {
            position: relative;
            z-index: 1;
        }

        .sale-detail-toolbar {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-bottom: 22px;
        }

        .sale-detail-toolbar .btn {
            border-color: rgba(255, 255, 255, .6);
            color: #fff;
            font-weight: 600;
        }

        .sale-detail-toolbar .btn:hover,
        .sale-detail-toolbar .btn:focus {
            background: rgba(255, 255, 255, .12);
            color: #fff;
        }

        .sale-detail-heading {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .sale-heading-icon {
            display: flex;
            flex: 0 0 56px;
            align-items: center;
            justify-content: center;
            width: 56px;
            height: 56px;
            border: 1px solid rgba(255, 255, 255, .2);
            border-radius: 14px;
            background: rgba(255, 255, 255, .1);
            color: #67e8f9;
            font-size: 1.5rem;
        }

        .sale-heading-eyebrow {
            margin-bottom: 3px;
            color: #a5f3fc;
            font-size: .82rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .sale-detail-title {
            margin: 0;
            color: #fff;
            font-size: clamp(1.45rem, 3vw, 2rem);
            font-weight: 700;
            line-height: 1.2;
        }

        .sale-detail-subtitle {
            margin-top: 6px;
            color: #e2e8f0;
            font-size: 1rem;
        }

        .sale-detail-status {
            margin-left: auto;
            text-align: right;
            white-space: nowrap;
        }

        .sale-detail-status .badge {
            margin: 2px;
            padding: 8px 12px;
            font-size: .86rem;
        }

        .sale-detail-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 8px;
            margin-top: 20px;
        }

        .sale-detail-actions .btn {
            font-weight: 600;
        }

        .sale-detail-content {
            margin-top: -28px;
            padding-bottom: 40px;
            min-width: 0;
        }

        .sale-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .sale-summary-card {
            display: flex;
            min-height: 96px;
            align-items: center;
            gap: 13px;
            padding: 16px 18px;
            border: 1px solid #e2e8f0;
            border-radius: 13px;
            background: #fff;
            box-shadow: 0 5px 16px rgba(15, 23, 42, .07);
            color: #172033;
        }

        .sale-summary-card-primary {
            border-color: #a5f3fc;
            background: linear-gradient(135deg, #fff 0%, #ecfeff 100%);
        }

        .sale-summary-icon {
            display: flex;
            flex: 0 0 44px;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            border-radius: 11px;
            background: #e0f2fe;
            color: #0369a1;
            font-size: 1.2rem;
        }

        .sale-summary-card-primary .sale-summary-icon {
            background: #cffafe;
            color: #0e7490;
        }

        .sale-summary-label {
            display: block;
            margin-bottom: 3px;
            color: #475569;
            font-size: .88rem;
            font-weight: 600;
        }

        .sale-summary-value {
            display: block;
            color: #0f172a;
            font-size: 1.35rem;
            font-weight: 700;
            line-height: 1.2;
        }

        .sale-detail-content .row,
        .sale-detail-content [class*="col-"] {
            min-width: 0;
        }

        .sale-detail .card {
            height: auto;
            margin-bottom: 20px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            border-radius: 13px;
            background: #fff;
            box-shadow: 0 5px 16px rgba(15, 23, 42, .05);
        }

        .sale-detail .card-header {
            padding: 16px 19px;
            border-bottom: 1px solid #e2e8f0;
            background: #fff;
            color: #172033;
            font-size: 1.05rem;
            font-weight: 700;
        }

        .sale-detail .card-body {
            color: #334155;
            font-size: .96rem;
        }

        .sale-detail .table {
            min-width: 570px;
            margin-bottom: 0;
            font-size: .94rem;
        }

        .sale-detail .table thead th {
            padding: 12px 14px;
            border-top: 0;
            border-bottom: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #334155;
            font-size: .82rem;
            font-weight: 700;
            letter-spacing: .035em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .sale-detail .table td,
        .sale-detail .table th {
            padding: 13px 14px;
            vertical-align: middle;
        }

        .sale-detail .table tbody td {
            color: #263449;
        }

        .sale-detail .sale-fact-label {
            display: block;
            margin-bottom: 4px;
            color: #475569;
            font-size: .86rem;
            font-weight: 600;
        }

        .sale-detail .sale-fact-value {
            color: #172033;
            font-size: .98rem;
            overflow-wrap: anywhere;
        }

        .sale-proof {
            min-width: 0;
            margin-bottom: 14px;
            padding: 15px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #f8fafc;
        }

        .sale-proof:last-child {
            margin-bottom: 0;
        }

        .sale-proof-thumbnail-button {
            display: block;
            width: 100%;
            margin-top: 12px;
            padding: 7px;
            border: 1px solid #dbe3ec;
            border-radius: 9px;
            background: #fff;
            cursor: zoom-in;
        }

        .sale-proof-thumbnail {
            display: block;
            width: 100%;
            max-height: 260px;
            border-radius: 5px;
            object-fit: contain;
        }

        .sale-proof-zoom-hint {
            display: block;
            margin-top: 6px;
            color: #475569;
            font-size: .85rem;
            text-align: center;
        }

        .sale-proof-pdf {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 12px;
            padding: 14px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #fff;
        }

        .sale-proof-pdf-icon {
            color: #dc3545;
            font-size: 1.8rem;
        }

        .sale-total-panel {
            border-top: 2px solid #06b6d4 !important;
            background: #ecfeff;
            color: #0e7490 !important;
            font-size: 1.05rem;
        }

        .sale-detail-empty {
            padding: 25px !important;
            color: #475569 !important;
            text-align: center;
        }

        .sale-proof-modal .modal-content {
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, .18);
            border-radius: 12px;
            background: #0f172a;
        }

        .sale-proof-modal .modal-header {
            border-bottom-color: rgba(255, 255, 255, .15);
            color: #fff;
        }

        .sale-proof-modal .modal-header .close {
            color: #fff;
            opacity: .9;
            text-shadow: none;
        }

        .sale-proof-modal .modal-body {
            padding: 12px;
            text-align: center;
        }

        .sale-proof-modal img {
            max-width: 100%;
            max-height: 82vh;
            object-fit: contain;
        }

        @media (min-width: 576px) {
            .sale-detail-page {
                margin-right: -1rem;
                margin-left: -1rem;
            }
        }

        @media (min-width: 768px) {
            .sale-detail-page {
                margin: -1.5rem;
            }
        }

        @media (max-width: 767.98px) {
            .sale-summary {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .sale-summary-card {
                min-height: 78px;
            }

            .sale-detail-content {
                margin-top: -22px;
            }
        }

        @media (max-width: 575.98px) {
            .sale-detail-page {
                margin-top: -1rem;
                margin-right: -0.5rem;
                margin-left: -0.5rem;
            }

            .sale-detail-hero {
                padding: 20px 0 44px;
            }

            .sale-detail-toolbar {
                justify-content: stretch;
            }

            .sale-detail-toolbar .btn {
                flex: 1;
                padding: 8px 6px;
                font-size: .88rem;
            }

            .sale-detail-heading {
                align-items: flex-start;
                gap: 10px;
            }

            .sale-heading-icon {
                flex-basis: 44px;
                width: 44px;
                height: 44px;
                border-radius: 11px;
                font-size: 1.2rem;
            }

            .sale-detail-title {
                font-size: 1.35rem;
            }

            .sale-detail-subtitle {
                font-size: .9rem;
            }

            .sale-detail-status {
                margin-left: 0;
                text-align: left;
                white-space: normal;
            }

            .sale-detail-actions {
                justify-content: stretch;
            }

            .sale-detail-actions .btn,
            .sale-detail-actions form {
                flex: 1 1 100%;
                width: 100%;
                margin: 0;
            }

            .sale-detail-actions form .btn {
                width: 100%;
            }

            .sale-detail-content {
                padding-right: 12px;
                padding-left: 12px;
            }

            .sale-detail .card-header {
                padding: 14px 16px;
            }
        }
    </style>

    @php
        $isTechnician = auth()->user()->hasRole('tecnico');
        $salesRoute = $isTechnician ? 'tecnico.ventas' : 'admin.ventas';
        $proofRoute = $isTechnician ? 'tecnico.comprobantes' : 'admin.comprobantes';
        $technicianCreatedSale = $venta->historial->contains(
            fn ($history) => (int) $history->id_usuario === (int) auth()->id()
                && in_array($history->accion, ['venta_creada', 'venta_presencial_registrada'], true)
        );
        $technicianReviewedSale = $venta->historial->contains(
            fn ($history) => (int) $history->id_usuario === (int) auth()->id()
                && $history->accion === 'comprobante_aprobado'
        );
        $canTechnicianInvoice = $isTechnician
            && ($technicianCreatedSale || $technicianReviewedSale)
            && $venta->estado === 'confirmada'
            && ($venta->devuelta_at === null || $venta->facturada_at !== null)
            && ($technicianCreatedSale || $venta->comprobantes->contains('estado', 'aprobado'));
        $totalUnidades = (int) $venta->detalles->sum('cantidad');
        $cantidadProductos = $venta->detalles->count();
        $estadoVisual = $venta->devuelta_at
            ? 'devuelta'
            : ($venta->entregada_at
                ? 'completada'
                : ($venta->estado === 'borrador'
                    ? ($venta->comprobantes->contains('estado', 'pendiente') ? 'en_revision' : 'pendiente_aprobacion')
                    : $venta->estado));
    @endphp

    <div class="sale-detail-page">
        <header class="sale-detail-hero">
            <div class="container">
                <div class="sale-detail-toolbar">
                    @unless ($isTechnician)
                        <a href="{{ route('admin.ventas.historial', $venta) }}" class="btn btn-outline-light">
                            <i class="bi bi-clock-history mr-1"></i>Historial
                        </a>
                    @endunless
                    <a href="{{ route($salesRoute.'.index') }}" class="btn btn-outline-light">
                        <i class="bi bi-arrow-left mr-1"></i>Volver a ventas
                    </a>
                    @unless ($isTechnician)
                        <a href="{{ route('admin.ventas.pdf', $venta) }}" class="btn btn-outline-light" target="_blank" rel="noopener">
                            <i class="bi bi-file-earmark-pdf mr-1"></i>Ver PDF
                        </a>
                        <a href="{{ route('admin.ventas.pdf', ['venta' => $venta, 'download' => 1]) }}" class="btn btn-outline-light">
                            <i class="bi bi-download mr-1"></i>Descargar PDF
                        </a>
                    @endunless
                    @if ($canTechnicianInvoice)
                        @if ($venta->facturada_at)
                            <a href="{{ route('tecnico.ventas.factura.descargar', $venta) }}" class="btn btn-success">
                                <i class="bi bi-download mr-1"></i>Descargar factura
                            </a>
                        @else
                            <form action="{{ route('tecnico.ventas.facturar', $venta) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-receipt mr-1"></i>Generar factura
                                </button>
                            </form>
                        @endif
                    @endif
                </div>

                <div class="sale-detail-heading">
                    <div class="sale-heading-icon" aria-hidden="true">
                        <i class="bi bi-receipt-cutoff"></i>
                    </div>
                    <div>
                        <div class="sale-heading-eyebrow">Gestión comercial</div>
                        <h1 class="sale-detail-title">Detalle de venta #{{ $venta->id }}</h1>
                        <p class="sale-detail-subtitle mb-0">
                            <i class="bi bi-calendar3 mr-1"></i>
                            {{ $venta->fecha?->format('d/m/Y H:i') ?? 'Fecha no disponible' }}
                            <span class="mx-1">·</span>
                            {{ $venta->cliente?->user?->name ?? 'Cliente sin vínculo' }}
                        </p>
                    </div>
                    <div class="sale-detail-status">
                        @include('livewire.admin.tables.commercial-status', ['status' => $estadoVisual])
                        @if ($venta->entregada_at)
                            <span class="badge badge-info">Entregada {{ $venta->entregada_at->format('d/m/Y H:i') }}</span>
                        @endif
                        @if ($venta->devuelta_at)
                            <span class="badge badge-info">Devuelta {{ $venta->devuelta_at->format('d/m/Y H:i') }}</span>
                        @endif
                    </div>
                </div>

                @unless ($isTechnician)
                <div class="sale-detail-actions">
                    @if ($venta->estado === 'borrador')
                        <a href="{{ route('admin.ventas.edit', $venta) }}" class="btn btn-outline-info">
                            <i class="bi bi-pencil-square mr-1"></i>Editar venta
                        </a>
                    @endif
                    @if ($venta->estado === 'confirmada' && !$venta->entregada_at)
                        <form action="{{ route('admin.ventas.entregada', $venta) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-info text-white" type="submit">
                                <i class="bi bi-box-seam mr-1"></i>Marcar entregada
                            </button>
                        </form>
                    @endif
                    @if (in_array($venta->estado, ['borrador', 'confirmada'], true) && !$venta->entregada_at)
                        <button class="btn btn-outline-danger" type="button" data-toggle="modal" data-target="#anular-venta-modal">
                            <i class="bi bi-exclamation-triangle mr-1"></i>Anular venta
                        </button>
                    @endif
                </div>
                @endunless
            </div>
        </header>

        <div class="container sale-detail-content">
            <div class="sale-summary">
                <div class="sale-summary-card sale-summary-card-primary">
                    <div class="sale-summary-icon" aria-hidden="true"><i class="bi bi-cash-stack"></i></div>
                    <div>
                        <span class="sale-summary-label">Total de la venta</span>
                        <span class="sale-summary-value">{{ number_format((float) $venta->total, 2) }} Bs</span>
                    </div>
                </div>
                <div class="sale-summary-card">
                    <div class="sale-summary-icon" aria-hidden="true"><i class="bi bi-box-seam"></i></div>
                    <div>
                        <span class="sale-summary-label">Productos diferentes</span>
                        <span class="sale-summary-value">{{ $cantidadProductos }}</span>
                    </div>
                </div>
                <div class="sale-summary-card">
                    <div class="sale-summary-icon" aria-hidden="true"><i class="bi bi-boxes"></i></div>
                    <div>
                        <span class="sale-summary-label">Unidades</span>
                        <span class="sale-summary-value">{{ $totalUnidades }}</span>
                    </div>
                </div>
            </div>

            <div class="sale-detail">
                @if ($errors->any())
                    <div class="alert alert-danger shadow-sm">{{ $errors->first() }}</div>
                @endif

                @if ($venta->estado === 'anulada')
            @php
                $cancellationReason = match ($venta->motivo_anulacion) {
                    'solicitud_cliente' => 'Solicitud del cliente',
                    'comprobante_invalido' => 'Comprobante de pago inválido',
                    'sin_disponibilidad' => 'Producto sin disponibilidad',
                    'reserva_vencida' => 'Reserva vencida',
                    'error_registro' => 'Error en el registro de la venta',
                    'otro' => 'Otro motivo',
                    default => $venta->motivo_anulacion ?: 'motivo no disponible',
                };
            @endphp
            <div class="alert alert-danger shadow-sm">
                <strong><i class="bi bi-x-octagon mr-1"></i>Venta anulada:</strong> {{ $cancellationReason }}
                @if ($venta->observaciones_anulacion)
                    <div>{{ $venta->observaciones_anulacion }}</div>
                @endif
                @if ($venta->devuelta_at)
                    <div class="alert alert-info">
                        <strong>Devolución total registrada:</strong> {{ $venta->observaciones_devolucion }}
                    </div>
                @endif
                <div>Anulada {{ $venta->anulado_at?->format('d/m/Y H:i') }} por {{ $venta->anulador?->name ?? 'usuario no disponible' }}.</div>
            </div>
        @endif

        <div class="row">
            <div class="col-lg-7">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white font-weight-bold">
                        <i class="bi bi-box-seam text-info mr-2"></i>Productos
                    </div>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th class="text-center">Cantidad</th>
                                    <th class="text-right">Precio unitario</th>
                                    <th class="text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($venta->detalles as $detalle)
                                    <tr>
                                        <td>{{ $detalle->descripcion }}</td>
                                        <td class="text-center">{{ $detalle->cantidad }}</td>
                                        <td class="text-right">{{ number_format((float) $detalle->precio_unitario, 2) }} Bs</td>
                                        <td class="text-right font-weight-bold">{{ number_format($detalle->cantidad * (float) $detalle->precio_unitario, 2) }} Bs</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-muted text-center">La venta no tiene productos.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="sale-total-panel">
                                    <th colspan="3" class="text-right">Total calculado</th>
                                    <th class="text-right">{{ number_format((float) $venta->total, 2) }} Bs</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="card-body">
                        <div class="text-secondary text-uppercase small font-weight-bold mb-1">Observaciones</div>
                        <p class="text-dark mb-0">{{ $venta->observaciones ?: 'Sin observaciones.' }}</p>
                    </div>
                </div>

                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-file-earmark-check text-info mr-2"></i>Comprobantes adjuntos</span>
                        <span class="badge badge-light">{{ $venta->comprobantes->count() }}</span>
                    </div>
                    <div class="card-body">
                        @forelse ($venta->comprobantes as $comprobante)
                            @php
                                $comprobanteUrl = route($proofRoute.'.imagen', $comprobante);
                                $esImagen = preg_match('/\.(jpg|jpeg|png)\.enc$/i', $comprobante->imagen) === 1;
                            @endphp
                            <article class="sale-proof">
                                <div class="d-flex justify-content-between align-items-start flex-wrap">
                                    <div>
                                        <h3 class="h6 font-weight-bold text-dark mb-1">
                                            Comprobante #{{ $comprobante->id_comprobante }}
                                        </h3>
                                        <div class="small text-secondary">
                                            <i class="bi bi-clock mr-1"></i>
                                            {{ $comprobante->fecha_envio?->format('d/m/Y H:i') ?? 'Fecha no disponible' }}
                                        </div>
                                    </div>
                                    <span class="badge badge-{{ $comprobante->estado === 'aprobado' ? 'success' : ($comprobante->estado === 'rechazado' ? 'danger' : 'warning') }} px-2 py-1">
                                        {{ ucfirst($comprobante->estado) }}
                                    </span>
                                </div>

                                @if ($esImagen)
                                    <button
                                        type="button"
                                        class="sale-proof-thumbnail-button"
                                        aria-label="Ampliar comprobante {{ $comprobante->id_comprobante }}"
                                        data-preview-url="{{ $comprobanteUrl }}"
                                        data-preview-name="Comprobante #{{ $comprobante->id_comprobante }}"
                                        onclick="verImagenGrande(this.dataset.previewUrl, this.dataset.previewName)"
                                    >
                                        <img
                                            src="{{ $comprobanteUrl }}"
                                            alt="Imagen del comprobante #{{ $comprobante->id_comprobante }}"
                                            class="sale-proof-thumbnail"
                                        >
                                        <span class="sale-proof-zoom-hint">
                                            <i class="bi bi-zoom-in mr-1"></i>Haz clic en la imagen para ampliarla
                                        </span>
                                    </button>
                                @else
                                    <div class="sale-proof-pdf">
                                        <i class="bi bi-file-earmark-pdf sale-proof-pdf-icon" aria-hidden="true"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">Comprobante en PDF</div>
                                            <a href="{{ $comprobanteUrl }}" target="_blank" rel="noopener">
                                                Abrir documento
                                            </a>
                                        </div>
                                    </div>
                                @endif

                                @if ($comprobante->motivo_rechazo)
                                    <div class="alert alert-danger mt-3 mb-0">
                                        <strong>Motivo del rechazo:</strong> {{ $comprobante->motivo_rechazo }}
                                    </div>
                                @endif

                                @if (
                                    $comprobante->estado === 'pendiente'
                                    && $venta->estado === 'borrador'
                                    && (!$isTechnician || !$technicianCreatedSale)
                                )
                                    <div class="mt-3 pt-3 border-top">
                                        <div class="font-weight-bold text-dark mb-2">Revisión del comprobante</div>

                                        <form action="{{ route($proofRoute.'.aprobar', $comprobante) }}" method="POST"
                                            class="mb-2"
                                            data-swal-confirm="Se confirmará la venta y se notificará al cliente para que genere su factura."
                                            data-swal-title="¿Aprobar comprobante?"
                                            data-swal-button="Aprobar">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-success">
                                                <i class="bi bi-check2-circle mr-1"></i>Aprobar
                                            </button>
                                        </form>

                                        <form action="{{ route($proofRoute.'.rechazar', $comprobante) }}" method="POST"
                                            data-swal-confirm="El cliente recibirá una notificación y podrá enviar otro comprobante."
                                            data-swal-title="¿Rechazar comprobante?"
                                            data-swal-button="Rechazar"
                                            data-swal-icon="warning">
                                            @csrf
                                            @method('PATCH')
                                            <div class="form-group">
                                                <label for="motivo-rechazo-detalle-{{ $comprobante->id_comprobante }}" class="font-weight-bold">
                                                    Observaciones del rechazo
                                                </label>
                                                <textarea
                                                    id="motivo-rechazo-detalle-{{ $comprobante->id_comprobante }}"
                                                    name="motivo_rechazo"
                                                    class="form-control"
                                                    rows="3"
                                                    maxlength="2000"
                                                    required
                                                    placeholder="Explica por qué se rechaza este comprobante"
                                                >{{ old('motivo_rechazo') }}</textarea>
                                            </div>
                                            <button type="submit" class="btn btn-outline-danger">
                                                <i class="bi bi-x-circle mr-1"></i>Rechazar
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </article>
                        @empty
                            <div class="sale-detail-empty">
                                <i class="bi bi-image d-block mb-2" aria-hidden="true"></i>
                                Esta venta no tiene comprobantes adjuntos.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white font-weight-bold">
                        <i class="bi bi-receipt text-info mr-2"></i>Datos de la operación
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <span class="sale-fact-label">Cliente</span>
                            <span class="sale-fact-value font-weight-bold">{{ $venta->cliente?->user?->name ?? 'No vinculado' }}</span>
                        </div>
                        <div class="mb-3">
                            <span class="sale-fact-label">Correo</span>
                            <span class="sale-fact-value">{{ $venta->cliente?->user?->email ?? '—' }}</span>
                        </div>
                        <div class="mb-3">
                            <span class="sale-fact-label">Método de pago</span>
                            <span class="sale-fact-value">{{ $venta->metodo_pago ?: '—' }}</span>
                        </div>
                        <div class="mb-3">
                            <span class="sale-fact-label">Razón social de esta venta</span>
                            <span class="sale-fact-value">{{ $venta->datosFiscales?->razon_social ?: '—' }}</span>
                        </div>
                        <div class="mb-3">
                            <span class="sale-fact-label">NIT de esta venta</span>
                            <span class="sale-fact-value">{{ $venta->datosFiscales?->nit ?: '—' }}</span>
                        </div>
                        @unless ($isTechnician)
                            <div class="mb-3">
                                <span class="sale-fact-label">Estado del reembolso</span>
                                <span class="sale-fact-value">{{ ucfirst(str_replace('_', ' ', $venta->reembolso_estado)) }}</span>
                            </div>
                            @if ($venta->reembolso_observaciones)
                                <div><strong>Observaciones del reembolso:</strong> {{ $venta->reembolso_observaciones }}</div>
                            @endif
                        @endunless
                    </div>
                </div>
                @unless ($isTechnician)
                @if (($venta->estado === 'anulada' || $venta->devuelta_at) && $venta->reembolso_estado === 'pendiente')
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white font-weight-bold">Registrar reembolso</div>
                        <div class="card-body">
                            <form action="{{ route('admin.ventas.reembolso', $venta) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <div class="form-group">
                                    <label for="reembolso-observaciones">Referencia o nota de reembolso</label>
                                    <textarea id="reembolso-observaciones" name="reembolso_observaciones" class="form-control" required maxlength="5000"></textarea>
                                </div>
                                <button class="btn btn-outline-success" type="submit">Marcar reembolso procesado</button>
                            </form>
                        </div>
                    </div>
                @endif
                @if ($venta->estado === 'confirmada' && $venta->entregada_at && !$venta->devuelta_at)
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white font-weight-bold">Registrar devolución total</div>
                        <div class="card-body">
                            <p class="text-muted">Confirma que recibiste todos los productos. La operación generará entradas independientes en el Kardex.</p>
                            <form action="{{ route('admin.ventas.devolver', $venta) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <div class="form-group">
                                    <label for="observaciones-devolucion">Observaciones de la devolución</label>
                                    <textarea id="observaciones-devolucion" name="observaciones_devolucion" class="form-control" rows="3" required maxlength="5000"></textarea>
                                </div>
                                <button class="btn btn-outline-warning" type="submit">Registrar devolución</button>
                            </form>
                        </div>
                    </div>
                @endif
                @endunless
                <div class="card shadow-sm">
                    <div class="card-header bg-white font-weight-bold">
                        <i class="bi bi-boxes text-info mr-2"></i>Reservas de inventario
                    </div>
                    <div class="card-body">
                        @forelse ($venta->reservas as $reserva)
                            <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                <span class="text-dark">{{ $reserva->producto?->nombre ?? 'Producto eliminado' }} × {{ $reserva->cantidad }}</span>
                                <span class="badge badge-{{ $reserva->estado === 'pendiente' ? 'warning' : ($reserva->estado === 'consumida' ? 'success' : 'secondary') }}">
                                    {{ ucfirst($reserva->estado) }}
                                </span>
                            </div>
                        @empty
                            <span class="text-muted">Sin reservas asociadas.</span>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
            </div>
        </div>
    </div>

    <div class="modal fade sale-proof-modal" id="modalImagenGrande" tabindex="-1" role="dialog"
        aria-labelledby="modalImagenGrandeTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="modalImagenGrandeTitulo">Comprobante</h2>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <img id="imagenGrande" src="" alt="" class="img-fluid">
                </div>
            </div>
        </div>
    </div>

    @unless ($isTechnician)
    @if (in_array($venta->estado, ['borrador', 'confirmada'], true) && !$venta->entregada_at)
        <div class="modal fade" id="anular-venta-modal" tabindex="-1" role="dialog" aria-labelledby="anular-venta-title" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <form action="{{ route('admin.ventas.anular', $venta) }}" method="POST" class="modal-content"
                    id="anular-venta-form" data-swal-confirm="Esta acción anulará la venta #{{ $venta->id }}. Revisa el motivo antes de confirmar."
                    data-swal-title="Confirmar anulación" data-swal-button="Anular venta" data-swal-icon="warning">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <h5 class="modal-title text-danger font-weight-bold" id="anular-venta-title">
                            <i class="bi bi-exclamation-triangle mr-2"></i>Anular venta #{{ $venta->id }}
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning">
                            <strong>Esta acción no se puede deshacer desde esta pantalla.</strong>
                            <div class="mt-1">Cliente: {{ $venta->cliente?->user?->name ?? 'No vinculado' }}</div>
                            <div>Total de la venta: {{ number_format((float) $venta->total, 2) }} Bs</div>
                        </div>
                        <div class="form-group">
                            <label for="motivo-anulacion" class="font-weight-bold">Motivo de anulación</label>
                            <select id="motivo-anulacion" name="motivo_anulacion" class="form-control" required>
                                <option value="">Selecciona un motivo</option>
                                <option value="solicitud_cliente">Solicitud del cliente</option>
                                <option value="comprobante_invalido">Comprobante de pago inválido</option>
                                <option value="sin_disponibilidad">Producto sin disponibilidad</option>
                                <option value="reserva_vencida">Reserva vencida</option>
                                <option value="error_registro">Error en el registro de la venta</option>
                                <option value="otro">Otro motivo</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="observaciones-anulacion" class="font-weight-bold">Observaciones</label>
                            <textarea id="observaciones-anulacion" name="observaciones_anulacion" class="form-control" rows="3" maxlength="5000"></textarea>
                            <small id="anulacion-otro-help" class="form-text text-muted">Obligatorio al elegir “Otro motivo”.</small>
                        </div>
                        @if ($venta->estado === 'confirmada')
                            <div class="alert alert-warning mb-0">Se revertirá el inventario si la entrega no está registrada. Si ya fue entregada, debe tramitarse una devolución.</div>
                        @endif
                        @endunless
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn btn-danger">
                                    <i class="bi bi-x-circle mr-1"></i>Confirmar anulación
                                </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('form[data-swal-confirm]').forEach(function(form) {
                form.addEventListener('submit', function(event) {
                    if (form.dataset.confirmed === 'true') return;
                    event.preventDefault();
                    Swal.fire({
                        icon: form.dataset.swalIcon || 'question',
                        title: form.dataset.swalTitle || '¿Continuar?',
                        text: form.dataset.swalConfirm,
                        showCancelButton: true,
                        confirmButtonText: form.dataset.swalButton || 'Continuar',
                        cancelButtonText: 'Cancelar',
                        confirmButtonColor: '#dc3545',
                        cancelButtonColor: '#64748b'
                    }).then(function(result) {
                        if (!result.isConfirmed) return;
                        form.dataset.confirmed = 'true';
                        form.requestSubmit();
                    });
                });
            });

            const reason = document.getElementById('motivo-anulacion');
            const observations = document.getElementById('observaciones-anulacion');
            if (!reason || !observations) return;
            const updateRequirement = function() {
                observations.required = reason.value === 'otro';
            };
            reason.addEventListener('change', updateRequirement);
            updateRequirement();
        });
    </script>
@endsection
