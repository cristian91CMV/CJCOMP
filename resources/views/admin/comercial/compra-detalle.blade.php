@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')
    <style>
        .purchase-detail-page {
            min-height: 80vh;
            margin: -1rem -0.5rem;
            background: transparent;
            color: #fff;
            font-size: 1rem;
        }

        .purchase-detail-hero {
            position: relative;
            overflow: hidden;
            padding: 28px 0 58px;
            background: linear-gradient(125deg, #0f172a 0%, #164e63 100%);
            color: #fff;
        }

        .purchase-detail-hero::after {
            position: absolute;
            top: -110px;
            right: 8%;
            width: 270px;
            height: 270px;
            border: 35px solid rgba(34, 211, 238, .09);
            border-radius: 50%;
            content: "";
            pointer-events: none;
        }

        .purchase-detail-toolbar,
        .purchase-detail-heading,
        .purchase-summary,
        .purchase-detail-content {
            position: relative;
            z-index: 1;
        }

        .purchase-detail-toolbar {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 24px;
        }

        .purchase-back-button {
            padding: 9px 15px;
            border: 1px solid rgba(255, 255, 255, .55);
            border-radius: 8px;
            color: #fff;
            font-size: .95rem;
            font-weight: 600;
        }

        .purchase-back-button:hover,
        .purchase-back-button:focus {
            border-color: #fff;
            background: rgba(255, 255, 255, .12);
            color: #fff;
            text-decoration: none;
        }

        .purchase-detail-heading {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .purchase-heading-icon {
            display: flex;
            flex: 0 0 58px;
            align-items: center;
            justify-content: center;
            width: 58px;
            height: 58px;
            border: 1px solid rgba(255, 255, 255, .2);
            border-radius: 15px;
            background: rgba(255, 255, 255, .1);
            color: #67e8f9;
            font-size: 1.65rem;
        }

        .purchase-heading-eyebrow {
            margin-bottom: 3px;
            color: #a5f3fc;
            font-size: .82rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .purchase-detail-title {
            margin: 0;
            color: #fff;
            font-size: clamp(1.45rem, 3vw, 2rem);
            font-weight: 700;
            line-height: 1.2;
        }

        .purchase-detail-subtitle {
            margin-top: 6px;
            color: #e2e8f0;
            font-size: 1rem;
        }

        .purchase-detail-status {
            margin-left: auto;
            white-space: nowrap;
        }

        .purchase-detail-status .badge {
            padding: 9px 14px;
            font-size: .9rem;
        }

        .purchase-detail-content {
            margin-top: -32px;
            padding-bottom: 40px;
            min-width: 0;
        }

        .purchase-detail-content .row,
        .purchase-detail-content [class*="col-"] {
            min-width: 0;
        }

        .purchase-summary {
            display: grid;
            grid-template-columns: 1.3fr 1fr 1fr;
            gap: 16px;
            margin-bottom: 22px;
        }

        .purchase-summary-card {
            display: flex;
            min-height: 105px;
            align-items: center;
            gap: 14px;
            padding: 18px 20px;
            border: 1px solid #e2e8f0;
            border-radius: 13px;
            background: #fff;
            box-shadow: 0 5px 16px rgba(15, 23, 42, .06);
        }

        .purchase-summary-card-total {
            border-color: #a5f3fc;
            background: linear-gradient(135deg, #fff 0%, #ecfeff 100%);
        }

        .purchase-summary-icon {
            display: flex;
            flex: 0 0 46px;
            align-items: center;
            justify-content: center;
            width: 46px;
            height: 46px;
            border-radius: 12px;
            background: #e0f2fe;
            color: #0369a1;
            font-size: 1.3rem;
        }

        .purchase-summary-card-total .purchase-summary-icon {
            background: #cffafe;
            color: #0e7490;
        }

        .purchase-summary-label {
            display: block;
            margin-bottom: 3px;
            color: #475569;
            font-size: .9rem;
            font-weight: 600;
        }

        .purchase-summary-value {
            display: block;
            color: #0f172a;
            font-size: 1.45rem;
            font-weight: 700;
            line-height: 1.2;
        }

        .purchase-detail-card {
            width: 100%;
            min-width: 0;
            margin-bottom: 20px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            border-radius: 13px;
            background: #fff;
            box-shadow: 0 5px 16px rgba(15, 23, 42, .05);
        }

        .purchase-detail-card-header {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 17px 20px;
            border-bottom: 1px solid #e2e8f0;
            background: #fff;
            color: #172033;
            font-size: 1.05rem;
            font-weight: 700;
        }

        .purchase-card-header-icon {
            color: #0891b2;
            font-size: 1.2rem;
        }

        .purchase-detail-table {
            min-width: 640px;
            margin: 0;
            font-size: .95rem;
        }

        .purchase-detail-table thead th {
            padding: 13px 15px;
            border-top: 0;
            border-bottom: 1px solid #dbe3ec;
            background: #f8fafc;
            color: #334155;
            font-size: .82rem;
            font-weight: 700;
            letter-spacing: .035em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .purchase-detail-table tbody td {
            padding: 15px;
            border-top: 1px solid #edf1f5;
            color: #263449;
            vertical-align: middle;
        }

        .purchase-detail-table tbody tr:first-child td {
            border-top: 0;
        }

        .purchase-product-name {
            display: block;
            color: #172033;
            font-size: 1rem;
            font-weight: 700;
        }

        .purchase-product-brand {
            display: block;
            margin-top: 3px;
            color: #64748b;
            font-size: .88rem;
        }

        .purchase-quantity {
            display: inline-block;
            min-width: 38px;
            padding: 5px 10px;
            border-radius: 20px;
            background: #e0f2fe;
            color: #075985;
            font-weight: 700;
            text-align: center;
        }

        .purchase-line-subtotal {
            color: #0f172a;
            font-weight: 700;
            white-space: nowrap;
        }

        .purchase-total-row th {
            padding: 17px 15px;
            border-top: 2px solid #06b6d4;
            background: #ecfeff;
            color: #0e7490;
            font-size: 1.05rem;
        }

        .purchase-total-value {
            font-size: 1.25rem !important;
            white-space: nowrap;
        }

        .purchase-empty-state {
            padding: 34px 20px !important;
            color: #475569 !important;
            font-size: .95rem;
            text-align: center;
        }

        .purchase-fact {
            padding: 15px 20px;
            border-bottom: 1px solid #edf1f5;
        }

        .purchase-fact:last-child {
            border-bottom: 0;
        }

        .purchase-fact-label {
            display: block;
            margin-bottom: 4px;
            color: #475569;
            font-size: .85rem;
            font-weight: 600;
        }

        .purchase-fact-value {
            display: block;
            color: #172033;
            font-size: 1rem;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .purchase-observations {
            max-width: 100%;
            margin: 0;
            padding: 16px 20px;
            border-left: 4px solid #06b6d4;
            border-radius: 5px;
            background: #f8fafc;
            color: #334155;
            font-size: .95rem;
            line-height: 1.55;
            overflow-wrap: anywhere;
            word-break: break-word;
            white-space: pre-wrap;
        }

        @media (min-width: 576px) {
            .purchase-detail-page {
                margin-right: -1rem;
                margin-left: -1rem;
            }
        }

        @media (min-width: 768px) {
            .purchase-detail-page {
                margin: -1.5rem;
            }

            .purchase-detail-hero {
                padding-top: 34px;
                padding-bottom: 64px;
            }

            .purchase-detail-toolbar {
                margin-bottom: 28px;
            }
        }

        @media (max-width: 767.98px) {
            .purchase-summary {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .purchase-summary-card {
                min-height: 82px;
                padding: 14px 16px;
            }

            .purchase-summary-value {
                font-size: 1.3rem;
            }

            .purchase-detail-content {
                margin-top: -27px;
            }
        }

        @media (max-width: 575.98px) {
            .purchase-detail-page {
                margin-top: -1rem;
                margin-right: -0.5rem;
                margin-left: -0.5rem;
            }

            .purchase-detail-hero {
                padding: 22px 0 48px;
            }

            .purchase-detail-toolbar {
                margin-bottom: 20px;
            }

            .purchase-detail-heading {
                align-items: flex-start;
                gap: 11px;
            }

            .purchase-heading-icon {
                flex-basis: 44px;
                width: 44px;
                height: 44px;
                border-radius: 11px;
                font-size: 1.2rem;
            }

            .purchase-detail-title {
                font-size: 1.35rem;
            }

            .purchase-detail-subtitle {
                font-size: .92rem;
            }

            .purchase-detail-status {
                margin-left: 0;
            }

            .purchase-detail-status .badge {
                padding: 7px 10px;
                font-size: .82rem;
            }

            .purchase-detail-content {
                padding-right: 12px;
                padding-left: 12px;
            }

            .purchase-detail-card-header {
                padding: 14px 16px;
            }
        }
    </style>

    <div class="purchase-detail-page">
        <header class="purchase-detail-hero">
            <div class="container">
                <div class="purchase-detail-toolbar">
                    <a href="{{ route('admin.compras.index') }}" class="purchase-back-button">
                        <i class="bi bi-arrow-left mr-1"></i>Volver al historial
                    </a>
                </div>

                <div class="purchase-detail-heading">
                    <div class="purchase-heading-icon" aria-hidden="true">
                        <i class="bi bi-receipt-cutoff"></i>
                    </div>
                    <div>
                        <div class="purchase-heading-eyebrow">Compras de proveedores</div>
                        <h1 class="purchase-detail-title">Detalle de compra #{{ $compra->id }}</h1>
                        <p class="purchase-detail-subtitle mb-0">
                            <i class="bi bi-calendar3 mr-1"></i>
                            {{ $compra->fecha?->format('d/m/Y H:i') ?? 'Fecha no disponible' }}
                            <span class="mx-1">·</span>
                            {{ $compra->razon_social }}
                        </p>
                    </div>
                    <div class="purchase-detail-status">
                        @include('livewire.admin.tables.commercial-status', ['status' => $compra->estado])
                    </div>
                </div>
            </div>
        </header>

        <div class="container purchase-detail-content">
            <div class="purchase-summary">
                <div class="purchase-summary-card purchase-summary-card-total">
                    <div class="purchase-summary-icon" aria-hidden="true">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div>
                        <span class="purchase-summary-label">Total de la compra</span>
                        <span class="purchase-summary-value">{{ number_format($total, 2) }} Bs</span>
                    </div>
                </div>
                <div class="purchase-summary-card">
                    <div class="purchase-summary-icon" aria-hidden="true">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <div>
                        <span class="purchase-summary-label">Productos diferentes</span>
                        <span class="purchase-summary-value">{{ $cantidadProductos }}</span>
                    </div>
                </div>
                <div class="purchase-summary-card">
                    <div class="purchase-summary-icon" aria-hidden="true">
                        <i class="bi bi-boxes"></i>
                    </div>
                    <div>
                        <span class="purchase-summary-label">Unidades compradas</span>
                        <span class="purchase-summary-value">{{ $totalUnidades }}</span>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    <section class="purchase-detail-card" aria-labelledby="purchase-products-heading">
                        <div class="purchase-detail-card-header" id="purchase-products-heading">
                            <i class="bi bi-box-seam purchase-card-header-icon" aria-hidden="true"></i>
                            <span>Productos comprados</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table purchase-detail-table">
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th class="text-center">Cantidad</th>
                                        <th class="text-right">Costo unitario</th>
                                        <th class="text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($compra->detalles as $detalle)
                                        <tr>
                                            <td>
                                                <span class="purchase-product-name">
                                                    {{ $detalle->producto?->nombre ?? $detalle->descripcion }}
                                                </span>
                                                @if ($detalle->producto?->marca)
                                                    <span class="purchase-product-brand">{{ $detalle->producto->marca }}</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <span class="purchase-quantity">{{ $detalle->cantidad_compra }}</span>
                                            </td>
                                            <td class="text-right text-nowrap">
                                                {{ number_format((float) $detalle->costo_compra, 4) }} Bs
                                            </td>
                                            <td class="text-right purchase-line-subtotal">
                                                {{ number_format($detalle->cantidad_compra * (float) $detalle->costo_compra, 2) }} Bs
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="purchase-empty-state">
                                                <i class="bi bi-inbox d-block mb-2" aria-hidden="true"></i>
                                                Esta compra todavía no tiene productos registrados.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr class="purchase-total-row">
                                        <th colspan="3" class="text-right">Total de la compra</th>
                                        <th class="text-right purchase-total-value">{{ number_format($total, 2) }} Bs</th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </section>
                </div>

                <aside class="col-lg-4">
                    <section class="purchase-detail-card" aria-labelledby="purchase-supplier-heading">
                        <div class="purchase-detail-card-header" id="purchase-supplier-heading">
                            <i class="bi bi-building purchase-card-header-icon" aria-hidden="true"></i>
                            <span>Datos del proveedor</span>
                        </div>
                        <div class="purchase-fact">
                            <span class="purchase-fact-label">Razón social</span>
                            <span class="purchase-fact-value">{{ $compra->razon_social }}</span>
                        </div>
                        <div class="purchase-fact">
                            <span class="purchase-fact-label">NIT</span>
                            <span class="purchase-fact-value">{{ $compra->nit ?: 'No registrado' }}</span>
                        </div>
                        <div class="purchase-fact">
                            <span class="purchase-fact-label">Comprobante</span>
                            <span class="purchase-fact-value">{{ $compra->comprobante ?: 'No registrado' }}</span>
                        </div>
                        <div class="purchase-fact">
                            <span class="purchase-fact-label">Registrado por</span>
                            <span class="purchase-fact-value">{{ $compra->usuario?->name ?? 'Usuario no disponible' }}</span>
                        </div>
                    </section>

                    <section class="purchase-detail-card" aria-labelledby="purchase-notes-heading">
                        <div class="purchase-detail-card-header" id="purchase-notes-heading">
                            <i class="bi bi-card-text purchase-card-header-icon" aria-hidden="true"></i>
                            <span>Observaciones</span>
                        </div>
                        <div class="purchase-observations">
                            {{ $compra->observaciones ?: 'Sin observaciones.' }}
                        </div>
                    </section>
                </aside>
            </div>
        </div>
    </div>
@endsection
