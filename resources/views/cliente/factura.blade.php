<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Factura de venta #{{ $venta->id }}</title>
    <style>
        @page {
            size: A4;
            margin: 14mm 14mm 20mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            color: #1e293b;
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.45;
            margin: 0;
        }

        .pdf-header {
            align-items: center;
            border-bottom: 2px solid #06b6d4;
            display: flex;
            justify-content: space-between;
            margin-bottom: 12mm;
            padding: 0 0 9px;
        }

        .brand {
            align-items: center;
            display: flex;
            gap: 12px;
        }

        .brand-logo {
            height: 54px;
            object-fit: contain;
            width: 62px;
        }

        .brand-name {
            color: #0f172a;
            font-size: 15pt;
            font-weight: 700;
            line-height: 1.2;
        }

        .brand-tagline,
        .company-contact {
            color: #475569;
            font-size: 8pt;
        }

        .document-heading {
            color: #0e7490;
            font-size: 15pt;
            font-weight: 700;
            margin: 0;
            text-align: right;
            text-transform: uppercase;
        }

        .document-number {
            color: #334155;
            font-size: 10pt;
            font-weight: 700;
            margin-top: 3px;
            text-align: right;
        }

        .document-date {
            color: #64748b;
            font-size: 8pt;
            margin-top: 2px;
            text-align: right;
        }

        .section-title {
            border-left: 3px solid #06b6d4;
            color: #0f172a;
            font-size: 10pt;
            margin: 0 0 9px;
            padding-left: 8px;
        }

        .customer-panel {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            margin-bottom: 20px;
            padding: 12px 14px;
        }

        .customer-grid {
            border-collapse: collapse;
            width: 100%;
        }

        .customer-grid td {
            padding: 4px 8px 4px 0;
            vertical-align: top;
            width: 50%;
            overflow-wrap: anywhere;
        }

        .label {
            color: #64748b;
            display: block;
            font-size: 7.5pt;
            font-weight: 700;
            margin-bottom: 2px;
            text-transform: uppercase;
        }

        .value {
            color: #1e293b;
            font-weight: 600;
        }

        .product-table {
            border-collapse: collapse;
            margin-bottom: 16px;
            width: 100%;
        }

        .product-table thead {
            display: table-header-group;
        }

        .product-table tr {
            page-break-inside: avoid;
        }

        .product-table th {
            background: #0f172a;
            color: #fff;
            font-size: 8pt;
            font-weight: 700;
            padding: 9px 8px;
            text-align: left;
        }

        .product-table td {
            border-bottom: 1px solid #dbe3ec;
            color: #334155;
            padding: 9px 8px;
            vertical-align: top;
        }

        .product-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .align-right {
            text-align: right !important;
            white-space: nowrap;
        }

        .align-center {
            text-align: center !important;
        }

        .summary {
            margin-left: auto;
            page-break-inside: avoid;
            width: 48%;
        }

        .summary-table {
            border-collapse: collapse;
            width: 100%;
        }

        .summary-table td {
            border-bottom: 1px solid #e2e8f0;
            padding: 7px 8px;
        }

        .summary-total td {
            border-bottom: 2px solid #06b6d4;
            color: #0e7490;
            font-size: 12pt;
            font-weight: 700;
        }

        .payment-status {
            background: #dcfce7;
            border-radius: 20px;
            color: #166534;
            display: inline-block;
            font-size: 8pt;
            font-weight: 700;
            padding: 4px 10px;
        }

        .observations {
            border-left: 3px solid #94a3b8;
            color: #475569;
            margin-top: 20px;
            padding: 4px 0 4px 10px;
            page-break-inside: avoid;
        }

    </style>
</head>
<body>
    @php
        $customer = $venta->cliente;
        $customerName = trim(implode(' ', array_filter([
            $customer?->nombre,
            $customer?->apellido_paterno,
            $customer?->apellido_materno,
        ]))) ?: ($customer?->user?->name ?? 'S/N');
        $logoPath = public_path('assets/img/misc/Cheddar Gothic Serif.png');
        $logoData = base64_encode(file_get_contents($logoPath));
    @endphp

    <header class="pdf-header">
        <div class="brand">
            <img class="brand-logo" src="data:image/png;base64,{{ $logoData }}" alt="Logotipo CJCOMP">
            <div>
                <div class="brand-name">CRISTIAN Y JOHAN COMPUTERS</div>
                <div class="brand-tagline">CJCOMP · Tecnología y servicio</div>
                <div class="company-contact">{{ config('company.address') }}</div>
                @if (config('company.phone'))
                    <div class="company-contact">Contacto: +591 {{ config('company.phone') }}</div>
                @endif
            </div>
        </div>
        <div>
            <h1 class="document-heading">Factura de venta</h1>
            <div class="document-number">N.º {{ $venta->id }}</div>
            <div class="document-date">Emitida: {{ $fechaFactura->format('d/m/Y H:i') }}</div>
        </div>
    </header>

    <main>
        <section class="customer-panel">
            <h2 class="section-title">Datos del cliente</h2>
            <table class="customer-grid">
                <tr>
                    <td>
                        <span class="label">Cliente</span>
                        <span class="value">{{ $customerName }}</span>
                    </td>
                    @if ($customer?->ci_nit)
                        <td>
                            <span class="label">Documento de identidad</span>
                            <span class="value">{{ $customer->ci_nit }}@if ($customer->expedido) — {{ $customer->expedido }}@endif</span>
                        </td>
                    @endif
                </tr>
                @if ($venta->datosFiscales?->razon_social || $venta->datosFiscales?->nit)
                    <tr>
                        @if ($venta->datosFiscales?->razon_social)
                            <td>
                                <span class="label">Razón social</span>
                                <span class="value">{{ $venta->datosFiscales->razon_social }}</span>
                            </td>
                        @endif
                        @if ($venta->datosFiscales?->nit)
                            <td>
                                <span class="label">NIT</span>
                                <span class="value">{{ $venta->datosFiscales->nit }}</span>
                            </td>
                        @endif
                    </tr>
                @endif
                @if ($customer?->user?->email)
                    <tr>
                        <td colspan="2">
                            <span class="label">Correo</span>
                            <span class="value">{{ $customer->user->email }}</span>
                        </td>
                    </tr>
                @endif
            </table>
        </section>

        <section>
            <h2 class="section-title">Detalle de productos</h2>
            <table class="product-table">
                <thead>
                    <tr>
                        <th class="align-center" style="width: 7%;">N.º</th>
                        <th>Descripción</th>
                        <th class="align-center" style="width: 12%;">Cantidad</th>
                        <th class="align-right" style="width: 20%;">Precio unitario</th>
                        <th class="align-right" style="width: 20%;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($venta->detalles as $detalle)
                        <tr>
                            <td class="align-center">{{ $loop->iteration }}</td>
                            <td>{{ $detalle->descripcion }}</td>
                            <td class="align-center">{{ $detalle->cantidad }}</td>
                            <td class="align-right">{{ number_format((float) $detalle->precio_unitario, 2) }} Bs</td>
                            <td class="align-right">{{ number_format($detalle->cantidad * (float) $detalle->precio_unitario, 2) }} Bs</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="summary">
            <table class="summary-table">
                <tr>
                    <td>Método de pago</td>
                    <td class="align-right">{{ $venta->metodo_pago ?: 'No especificado' }}</td>
                </tr>
                <tr>
                    <td>Estado del pago</td>
                    <td class="align-right"><span class="payment-status">Confirmado</span></td>
                </tr>
                <tr class="summary-total">
                    <td>Total</td>
                    <td class="align-right">{{ number_format((float) $venta->total, 2) }} Bs</td>
                </tr>
            </table>
        </section>

        @if ($venta->observaciones)
            <section class="observations">
                <span class="label">Observaciones</span>
                {{ $venta->observaciones }}
            </section>
        @endif
    </main>

</body>
</html>
