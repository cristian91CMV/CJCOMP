<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte mensual de ventas {{ $inicio->format('m/Y') }}</title>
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
            font-size: 8px;
            line-height: 1.35;
        }

        h1,
        h2,
        h3,
        p {
            margin: 0;
        }

        .header {
            width: 100%;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #06b6d4;
            border-collapse: collapse;
        }

        .header td {
            vertical-align: middle;
        }

        .brand {
            color: #0f172a;
            font-size: 14px;
            font-weight: bold;
        }

        .muted,
        .label {
            color: #64748b;
        }

        .document-title {
            color: #0e7490;
            font-size: 14px;
            font-weight: bold;
            text-align: right;
            text-transform: uppercase;
        }

        .document-meta {
            margin-top: 3px;
            color: #64748b;
            font-size: 7px;
            text-align: right;
        }

        .summary {
            width: 100%;
            margin-bottom: 12px;
            border-collapse: separate;
            border-spacing: 5px;
        }

        .summary td {
            width: auto;
            padding: 8px;
            border: 1px solid #dbe3ec;
            background: #f8fafc;
            vertical-align: top;
        }

        .label {
            display: block;
            margin-bottom: 3px;
            font-size: 7px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .metric {
            color: #0f172a;
            font-size: 12px;
            font-weight: bold;
        }

        .sale-count-summary td {
            width: 20%;
        }

        .sales-period-summary td {
            width: 50%;
        }

        .sale {
            margin: 0 0 13px;
            border: 1px solid #cbd5e1;
            page-break-inside: auto;
        }

        .sale-heading {
            width: 100%;
            padding: 7px;
            border-bottom: 1px solid #dbe3ec;
            background: #f1f5f9;
            border-collapse: collapse;
        }

        .sale-heading td {
            vertical-align: middle;
        }

        .sale-number {
            color: #0e7490;
            font-size: 10px;
            font-weight: bold;
        }

        .sale-status {
            color: #334155;
            font-weight: bold;
            text-align: right;
        }

        .sale-meta {
            width: 100%;
            border-collapse: collapse;
        }

        .sale-meta td {
            width: 50%;
            padding: 5px 7px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        .product-table {
            width: 100%;
            border-collapse: collapse;
        }

        .product-table thead {
            display: table-header-group;
        }

        .product-table tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .product-table th {
            padding: 6px 7px;
            background: #0f172a;
            color: #fff;
            font-size: 7px;
            text-align: left;
        }

        .product-table td {
            padding: 5px 7px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        .right {
            text-align: right !important;
            white-space: nowrap;
        }

        .sale-total {
            padding: 7px;
            background: #ecfeff;
            color: #0e7490;
            font-size: 9px;
            font-weight: bold;
            text-align: right;
        }

        .empty {
            padding: 18px;
            border: 1px solid #dbe3ec;
            color: #64748b;
            text-align: center;
        }

        .footer {
            margin-top: 12px;
            padding-top: 6px;
            border-top: 1px solid #cbd5e1;
            color: #64748b;
            font-size: 7px;
            text-align: center;
        }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <div class="brand">CRISTIAN Y JOHAN COMPUTERS</div>
                <div class="muted">Reporte administrativo de ventas</div>
            </td>
            <td>
                <h1 class="document-title">Resumen mensual detallado</h1>
                <div class="document-meta">Periodo: {{ $inicio->format('m/Y') }}</div>
                <div class="document-meta">Generado {{ now()->format('d/m/Y H:i') }}</div>
            </td>
        </tr>
    </table>

    <table class="summary sale-count-summary">
        <tr>
            <td>
                <span class="label">Ventas registradas</span>
                <span class="metric">{{ $resumen['total'] }}</span>
            </td>
            <td>
                <span class="label">Confirmadas</span>
                <span class="metric">{{ $resumen['confirmadas'] }}</span>
            </td>
            <td>
                <span class="label">Pendientes</span>
                <span class="metric">{{ $resumen['pendientes'] }}</span>
            </td>
            <td>
                <span class="label">Anuladas</span>
                <span class="metric">{{ $resumen['anuladas'] }}</span>
            </td>
            <td>
                <span class="label">Devueltas</span>
                <span class="metric">{{ $resumen['devueltas'] }}</span>
            </td>
        </tr>
    </table>

    <table class="summary sales-period-summary">
        <tr>
            <td>
                <span class="label">Ingresos confirmados (sin devolución)</span>
                <span class="metric">{{ number_format((float) $resumen['ingresosConfirmados'], 2) }} Bs</span>
            </td>
            <td>
                <span class="label">Rango incluido</span>
                <span class="metric">{{ $inicio->format('d/m/Y') }} – {{ $finExclusivo->copy()->subSecond()->format('d/m/Y') }}</span>
            </td>
        </tr>
    </table>

    @forelse ($ventas as $venta)
        @php
            $estadoReporte = match (true) {
                $venta->devuelta_at !== null => 'Devuelta',
                $venta->entregada_at !== null => 'Completada',
                $venta->estado === 'borrador' && $venta->comprobantes->contains('estado', 'pendiente') => 'En revisión',
                $venta->estado === 'borrador' => 'Pendiente de aprobación',
                default => ucfirst($venta->estado),
            };
        @endphp
        <section class="sale">
            <table class="sale-heading">
                <tr>
                    <td class="sale-number">Venta #{{ $venta->id }}</td>
                    <td class="sale-status">{{ $estadoReporte }} · {{ $venta->fecha?->format('d/m/Y H:i') ?? 'Fecha no disponible' }}</td>
                </tr>
            </table>
            <table class="sale-meta">
                <tr>
                    <td>
                        <span class="label">Cliente</span>
                        {{ $venta->cliente?->user?->name ?? 'Cliente sin vínculo' }}
                        @if ($venta->cliente?->user?->email)
                            <span class="muted"> · {{ $venta->cliente->user->email }}</span>
                        @endif
                    </td>
                    <td>
                        <span class="label">Pago / identificación fiscal</span>
                        {{ $venta->metodo_pago ?: 'Sin método registrado' }}
                        · {{ $venta->datosFiscales?->razon_social ?: 'Sin razón social' }}
                        · NIT {{ $venta->datosFiscales?->nit ?: '—' }}
                    </td>
                </tr>
            </table>
            <table class="product-table">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th class="right">Cant.</th>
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
                            <td colspan="4" class="muted">Sin productos asociados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="sale-total">Total de la venta: {{ number_format((float) $venta->total, 2) }} Bs</div>
        </section>
    @empty
        <div class="empty">No se registraron ventas durante el mes seleccionado.</div>
    @endforelse

    <div class="footer">Reporte interno generado por el sistema. No sustituye facturas ni comprobantes tributarios.</div>
</body>
</html>
