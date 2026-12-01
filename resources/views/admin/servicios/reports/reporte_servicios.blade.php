<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Reporte de servicio #{{ $servicio->id }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 9mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #1e293b;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            line-height: 1.35;
        }

        h1,
        h2,
        h3,
        p {
            margin: 0;
        }

        .header,
        .section,
        .evidence-row {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .header {
            width: 100%;
            margin-bottom: 8px;
            padding-bottom: 7px;
            border-bottom: 2px solid #06b6d4;
            border-collapse: collapse;
        }

        .header td {
            vertical-align: middle;
        }

        .client-name {
            color: #0f172a;
            font-size: 16px;
            line-height: 1.2;
        }

        .client-details {
            margin-top: 3px;
            color: #475569;
            font-size: 9px;
        }

        .logo {
            width: 90px;
            max-height: 40px;
            object-fit: contain;
        }

        .eyebrow,
        .label {
            color: #64748b;
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .summary {
            width: 100%;
            margin-bottom: 8px;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            border-collapse: separate;
            border-spacing: 0;
        }

        .summary td {
            padding: 4px 5px;
            vertical-align: top;
        }

        .order-heading {
            padding-bottom: 7px !important;
            border-bottom: 1px solid #e2e8f0;
        }

        .order-number {
            margin-top: 1px;
            color: #0891b2;
            font-size: 20px;
            line-height: 1.1;
        }

        .status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 10px;
            background: #cffafe;
            color: #155e75;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .service-name {
            padding: 7px 5px 5px;
            color: #0f172a;
            font-size: 14px;
        }

        .description {
            padding: 7px 8px;
            border-left: 3px solid #06b6d4;
            background: #f8fafc;
            overflow-wrap: anywhere;
        }

        .description p {
            margin-top: 3px;
            white-space: pre-wrap;
        }

        .details {
            width: 100%;
            margin-top: 6px;
            border-collapse: collapse;
        }

        .details td {
            width: 25%;
            padding: 5px;
            border-top: 1px solid #e2e8f0;
            vertical-align: top;
        }

        .value {
            margin-top: 2px;
            color: #0f172a;
            font-size: 10px;
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        .cost {
            color: #0891b2;
            font-size: 13px;
        }

        .evidence-heading {
            margin: 8px 0 5px;
            padding-left: 6px;
            border-left: 3px solid #06b6d4;
            color: #0f172a;
            font-size: 12px;
        }

        .evidence-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 5px;
        }

        .evidence-card {
            width: 50%;
            padding: 5px;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            vertical-align: top;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .evidence-image {
            display: block;
            width: 100%;
            height: 82px;
            object-fit: contain;
        }

        .evidence-description {
            margin-top: 3px;
            color: #475569;
            font-size: 8px;
            overflow-wrap: anywhere;
        }

        @media print {
            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>
    <table class="header">
        <tr>
            <td>
                <div class="eyebrow">Propietario del equipo</div>
                <h1 class="client-name">
                    {{ $servicio->cliente->nombre }}
                    {{ $servicio->cliente->apellido_paterno }}
                    {{ $servicio->cliente->apellido_materno }}
                </h1>
                <p class="client-details">
                    CI/NIT: {{ $servicio->cliente->ci_nit ?? 'Sin registro' }}
                    · Expedido: {{ $servicio->cliente->expedido ?? 'S/N' }}
                    · Teléfono: {{ $servicio->cliente->telefono ?? 'No registrado' }}
                </p>
                <p class="client-details">
                    Correo: {{ $servicio->cliente->user->email ?? 'No registrado' }}
                    · Dirección: {{ $servicio->cliente->direccion ?? 'No especificada' }}
                </p>
            </td>
            <td width="100" align="right">
                <img src="{{ public_path('assets/img/misc/Cheddar Gothic Serif.png') }}" class="logo" alt="CJ COMP">
            </td>
        </tr>
    </table>

    <table class="summary section">
        <tr>
            <td class="order-heading">
                <div class="eyebrow">Orden técnica</div>
                <div class="order-number">#{{ $servicio->id }}</div>
            </td>
            <td class="order-heading" align="right">
                <span class="status">{{ str_replace('_', ' ', $servicio->estado) }}</span>
            </td>
        </tr>
        <tr>
            <td colspan="2" class="service-name">{{ $servicio->nombre_servicio }}</td>
        </tr>
        @if ($servicio->descripcion)
            <tr>
                <td colspan="2">
                    <div class="description">
                        <strong>Diagnóstico / observaciones</strong>
                        <p>{{ $servicio->descripcion }}</p>
                    </div>
                </td>
            </tr>
        @endif
        <tr>
            <td colspan="2" style="padding: 0;">
                <table class="details">
                    <tr>
                        @if (! auth()->check() || ! auth()->user()->hasRole('tecnico'))
                            <td>
                                <div class="label">Costo total</div>
                                <div class="value cost">Bs {{ number_format((float) $servicio->costo_servicio, 2) }}</div>
                            </td>
                        @endif
                        <td>
                            <div class="label">Ingreso</div>
                            <div class="value">{{ $servicio->fecha_agendada?->format('d/m/Y') ?? '-' }}</div>
                        </td>
                        <td>
                            <div class="label">Entrega estimada</div>
                            <div class="value">
                                {{ $servicio->fecha_estimada_entrega?->format('d/m/Y') ?? 'No definida' }}
                            </div>
                        </td>
                        <td>
                            <div class="label">Finalización</div>
                            <div class="value">
                                {{ $servicio->fecha_finalizacion?->format('d/m/Y H:i') ?? 'Pendiente' }}
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @php
        $evidenciaImagenes = $evidenciaImagenes ?? [];
        $evidenciasParaPdf = $servicio->evidencias->filter(
            fn ($evidencia) => isset($evidenciaImagenes[$evidencia->id])
        );
    @endphp

    @if ($evidenciasParaPdf->isNotEmpty())
        <section>
            <h2 class="evidence-heading">Evidencias de trabajo</h2>
            <table class="evidence-table">
                @foreach ($evidenciasParaPdf->chunk(2) as $chunk)
                    <tr class="evidence-row">
                        @foreach ($chunk as $evidencia)
                            <td class="evidence-card">
                                <img
                                    src="{{ $evidenciaImagenes[$evidencia->id] }}"
                                    class="evidence-image"
                                    alt="Evidencia del servicio"
                                >
                                <div class="evidence-description">
                                    <strong>{{ $evidencia->created_at?->format('d/m/Y H:i') ?? '' }}</strong>
                                    · {{ $evidencia->descripcion_progreso ?? 'Sin descripción' }}
                                </div>
                            </td>
                        @endforeach
                        @if ($chunk->count() === 1)
                            <td class="evidence-card"></td>
                        @endif
                    </tr>
                @endforeach
            </table>
        </section>
    @endif
</body>

</html>
