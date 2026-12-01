<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de venta #{{ $venta->id }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #263449;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9px;
            line-height: 1.4;
        }

        h1,
        h2,
        h3,
        p {
            margin: 0;
        }

        .header {
            width: 100%;
            margin-bottom: 14px;
            padding-bottom: 9px;
            border-bottom: 2px solid #06b6d4;
            border-collapse: collapse;
        }

        .header td {
            vertical-align: middle;
        }

        .brand {
            color: #0f172a;
            font-size: 15px;
            font-weight: bold;
        }

        .brand-subtitle,
        .muted,
        .label {
            color: #64748b;
        }

        .brand-subtitle,
        .label {
            font-size: 8px;
        }

        .document-title {
            color: #0e7490;
            font-size: 15px;
            font-weight: bold;
            text-align: right;
            text-transform: uppercase;
        }

        .document-meta {
            color: #475569;
            font-size: 8px;
            margin-top: 3px;
            text-align: right;
        }

        .section-title {
            margin: 14px 0 7px;
            padding-left: 7px;
            border-left: 3px solid #06b6d4;
            color: #0f172a;
            font-size: 10px;
        }

        .info-table,
        .product-table,
        .history-table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table {
            border: 1px solid #dbe3ec;
        }

        .info-table td {
            width: 50%;
            padding: 7px 8px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }

        .label {
            display: block;
            margin-bottom: 2px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .value {
            color: #1e293b;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 9px;
            background: #cffafe;
            color: #155e75;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .product-table {
            margin-top: 6px;
        }

        .product-table thead {
            display: table-header-group;
        }

        .product-table tr,
        .history-table tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .product-table th {
            padding: 7px;
            background: #0f172a;
            color: #fff;
            font-size: 8px;
            text-align: left;
        }

        .product-table td,
        .history-table td,
        .history-table th {
            padding: 7px;
            border-bottom: 1px solid #dbe3ec;
            text-align: left;
            vertical-align: top;
        }

        .product-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .right {
            text-align: right !important;
            white-space: nowrap;
        }

        .total-row td {
            border-top: 2px solid #06b6d4;
            background: #ecfeff;
            color: #0e7490;
            font-size: 11px;
            font-weight: bold;
        }

        .note {
            margin-top: 6px;
            padding: 8px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            overflow-wrap: anywhere;
            white-space: pre-wrap;
        }

        .proof-list {
            margin: 0;
            padding-left: 16px;
        }

        .proof-list li {
            margin-bottom: 4px;
        }

        .disclaimer {
            margin-top: 18px;
            padding-top: 7px;
            border-top: 1px solid #cbd5e1;
            color: #64748b;
            font-size: 7px;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $estadoReporte = match (true) {
            $venta->devuelta_at !== null => 'Devuelta',
            $venta->entregada_at !== null => 'Completada',
            $venta->estado === 'borrador' && $venta->comprobantes->contains('estado', 'pendiente') => 'En revisión',
            $venta->estado === 'borrador' => 'Pendiente de aprobación',
            default => ucfirst($venta->estado),
        };
    @endphp

    <table class="header">
        <tr>
            <td>
                <div class="brand">CRISTIAN Y JOHAN COMPUTERS</div>
                <div class="brand-subtitle">Reporte administrativo de venta</div>
            </td>
            <td>
                <h1 class="document-title">Detalle de venta</h1>
                <div class="document-meta">Generado {{ now()->format('d/m/Y H:i') }}</div>
                <div class="document-meta">Documento #{{ $venta->id }}</div>
            </td>
        </tr>
    </table>

    <table class="info-table">
        <tr>
            <td>
                <span class="label">Estado</span>
                <span class="status">{{ $estadoReporte }}</span>
            </td>
            <td>
                <span class="label">Fecha de venta</span>
                <span class="value">{{ $venta->fecha?->format('d/m/Y H:i') ?? 'No disponible' }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="label">Cliente</span>
                <span class="value">{{ $venta->cliente?->user?->name ?? 'Cliente sin vínculo' }}</span>
            </td>
            <td>
                <span class="label">Correo</span>
                <span class="value">{{ $venta->cliente?->user?->email ?? '—' }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="label">Método de pago</span>
                <span class="value">{{ $venta->metodo_pago ?: '—' }}</span>
            </td>
            <td>
                <span class="label">Registrada por</span>
                <span class="value">{{ $venta->usuario?->name ?? 'No disponible' }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="label">Razón social registrada</span>
                <span class="value">{{ $venta->datosFiscales?->razon_social ?: '—' }}</span>
            </td>
            <td>
                <span class="label">NIT registrado</span>
                <span class="value">{{ $venta->datosFiscales?->nit ?: '—' }}</span>
            </td>
        </tr>
    </table>

    <h2 class="section-title">Productos y montos</h2>
    <table class="product-table">
        <thead>
            <tr>
                <th>Producto</th>
                <th class="right">Cantidad</th>
                <th class="right">Precio unitario</th>
                <th class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($venta->detalles as $detalle)
                <tr>
                    <td>{{ $detalle->descripcion }}</td>
                    <td class="right">{{ $detalle->cantidad }}</td>
                    <td class="right">{{ number_format((float) $detalle->precio_unitario, 2) }} Bs</td>
                    <td class="right">{{ number_format($detalle->cantidad * (float) $detalle->precio_unitario, 2) }} Bs</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Esta venta no tiene productos registrados.</td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="3" class="right">TOTAL</td>
                <td class="right">{{ number_format((float) $venta->total, 2) }} Bs</td>
            </tr>
        </tbody>
    </table>

    <h2 class="section-title">Comprobantes de pago</h2>
    @forelse ($venta->comprobantes as $comprobante)
        <ul class="proof-list">
            <li>
                Comprobante #{{ $comprobante->id_comprobante }} —
                {{ ucfirst($comprobante->estado) }} —
                enviado {{ $comprobante->fecha_envio?->format('d/m/Y H:i') ?? 'en fecha no disponible' }}
                @if ($comprobante->motivo_rechazo)
                    — Motivo de rechazo: {{ $comprobante->motivo_rechazo }}
                @endif
            </li>
        </ul>
    @empty
        <div class="muted">Sin comprobantes asociados.</div>
    @endforelse

    @if ($venta->observaciones)
        <h2 class="section-title">Observaciones</h2>
        <div class="note">{{ $venta->observaciones }}</div>
    @endif

    @if ($venta->estado === 'anulada' || $venta->devuelta_at)
        <h2 class="section-title">Anulación y devolución</h2>
        <table class="info-table">
            @if ($venta->estado === 'anulada')
                <tr>
                    <td>
                        <span class="label">Motivo de anulación</span>
                        <span class="value">{{ str_replace('_', ' ', ucfirst($venta->motivo_anulacion ?: 'No especificado')) }}</span>
                    </td>
                    <td>
                        <span class="label">Anulada</span>
                        <span class="value">{{ $venta->anulado_at?->format('d/m/Y H:i') ?? 'Fecha no disponible' }} por {{ $venta->anulador?->name ?? 'usuario no disponible' }}</span>
                    </td>
                </tr>
                @if ($venta->observaciones_anulacion)
                    <tr>
                        <td colspan="2">
                            <span class="label">Observaciones de anulación</span>
                            <span class="value">{{ $venta->observaciones_anulacion }}</span>
                        </td>
                    </tr>
                @endif
            @endif
            @if ($venta->devuelta_at)
                <tr>
                    <td>
                        <span class="label">Devolución registrada</span>
                        <span class="value">{{ $venta->devuelta_at->format('d/m/Y H:i') }} por {{ $venta->receptorDevolucion?->name ?? 'usuario no disponible' }}</span>
                    </td>
                    <td>
                        <span class="label">Estado del reembolso</span>
                        <span class="value">{{ ucfirst(str_replace('_', ' ', $venta->reembolso_estado ?: 'no aplica')) }}</span>
                    </td>
                </tr>
                @if ($venta->observaciones_devolucion || $venta->reembolso_observaciones)
                    <tr>
                        <td colspan="2">
                            <span class="label">Observaciones</span>
                            <span class="value">{{ $venta->observaciones_devolucion }} {{ $venta->reembolso_observaciones }}</span>
                        </td>
                    </tr>
                @endif
            @endif
        </table>
    @endif

    @if ($venta->historial->isNotEmpty())
        <h2 class="section-title">Historial de cambios</h2>
        <table class="history-table">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Evento</th>
                    <th>Responsable</th>
                    <th>Detalle</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($venta->historial->sortBy('fecha') as $evento)
                    <tr>
                        <td>{{ $evento->fecha?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td>{{ str_replace('_', ' ', ucfirst($evento->accion)) }}</td>
                        <td>{{ $evento->usuario?->name ?? 'Sistema' }}</td>
                        <td>{{ $evento->descripcion ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="disclaimer">
        Reporte interno generado por el sistema. No sustituye una factura o comprobante tributario.
    </div>
</body>
</html>
