<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Reporte Servicio #{{ $servicio->id }}</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #ffffff;
            /* Fondo blanco para la hoja */
            color: #333;
            margin: 0;
            padding: 0;
        }

        .page {
            padding: 40px;
        }

        /* Encabezado: Avatar izquierda, Logo derecha */
        .header-table {
            width: 100%;
            border-bottom: 2px solid #06b6d4;
            margin-bottom: 30px;
            padding-bottom: 20px;
        }

        .avatar {
            width: 100px;
            height: 100px;
            border-radius: 12px;
            object-fit: cover;
            border: 2px solid #f4f7f6;
        }

        .logo-empresa {
            width: 140px;
            object-fit: contain;
        }

        .client-data h2 {
            margin: 0;
            color: #0f172a;
            font-size: 20px;
        }

        .client-data p {
            margin: 2px 0;
            font-size: 13px;
            color: #64748b;
        }

        /* Card Oscura (Estilo de tu sistema) */
        .card-dark {
            background-color: #0f172a;
            color: #ffffff;
            border-radius: 20px;
            padding: 30px;
            margin-top: 10px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        .text-cyan {
            color: #22d3ee;
        }

        .badge-status {
            background-color: #22d3ee;
            color: #0f172a;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }

        /* Grilla de información dentro de la card */
        .info-grid {
            width: 100%;
            margin-top: 20px;
            border-collapse: collapse;
        }

        .info-label {
            color: #94a3b8;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-value {
            font-size: 14px;
            margin-bottom: 15px;
        }

        .description-box {
            background: rgba(255, 255, 255, 0.05);
            border-left: 3px solid #22d3ee;
            padding: 15px;
            margin: 20px 0;
            font-size: 13px;
        }

        /* Evidencias */
        .evidence-table {
            width: 100%;
            margin-top: 10px;
            border-spacing: 15px;
        }

        .evidence-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 15px;
            padding: 10px;
            width: 50%;
            vertical-align: top;
        }

        .img-evidence {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 10px;
        }

        .evidence-desc {
            font-size: 12px;
            color: #475569;
            margin-top: 8px;
            text-align: center;
        }

        .page-break {
            page-break-after: always;
        }
    </style>
</head>

<body>

    <div class="page">
        <table class="header-table">
            <tr>
                <td width="110">
                    <img src="{{ $servicio->cliente->user->avatar_url }}" alt="Avatar" class="avatar">
                </td>
                <td class="client-data">
                    <span class="info-label" style="color:#0f172a">PROPIETARIO DEL EQUIPO</span>
                    <h2>{{ $servicio->cliente->nombre }} {{ $servicio->cliente->apellido_paterno }}
                        {{ $servicio->cliente->apellido_materno ?? '' }}</h2>
                    <p><strong>CI/NIT:</strong> {{ $servicio->cliente->ci_nit ?? 'Sin Registro' }}
                        <strong>Expedido:</strong>
                        {{ $servicio->cliente->expedido ?? 'S/N (NIT)' }}</p>
                    <p><strong>Ubicación:</strong> {{ $servicio->cliente->direccion?? 'No especificada' }}</p>
                </td>
                <td align="right">
                    <img src="{{ public_path('assets/img/misc/Cheddar Gothic Serif.png') }}"
                        class="logo-empresa rounded-circle" alt="CJ COMP">
                </td>
            </tr>
        </table>

        <div class="card-dark">
            <table width="100%">
                <tr>
                    <td>
                        <span class="info-label">ORDEN TÉCNICA</span>
                        <h1 style="margin: 0;" class="text-cyan">#{{ $servicio->id }}</h1>
                    </td>
                    <td align="right">
                        <span class="badge-status">{{ $servicio->estado }}</span>
                    </td>
                </tr>
            </table>

            <div style="border-top: 1px solid rgba(255,255,255,0.1); margin-top: 20px; padding-top: 20px;">
                <table width="100%">
                    <tr>
                        <td width="50%">
                            <span class="info-label">CONTACTO DIRECTO</span>
                            <div class="info-value">
                                <i class="fa fa-phone"></i> {{ $servicio->cliente->telefono }} <br>
                                <i class="fa fa-envelope"></i> {{ $servicio->cliente->user->email }}
                            </div>
                        </td>
                        <td width="50%">
                            <span class="info-label">TIPO DE CLIENTE</span>
                            <div class="info-value">
                                {{ $servicio->cliente->tipo_cliente ?? 'Particular' }} <br>
                                <small class="text-muted-custom">Registrado desde:
                                    {{ $servicio->cliente->created_at->format('d/m/Y') }}</small>
                            </div>
                        </td>
                    </tr>
                </table>
            </div>

            <h3 style="margin-top: 25px; font-size: 22px; border-bottom: 1px solid #22d3ee; display: inline-block;">
                {{ $servicio->nombre_servicio }}
            </h3>

            <div class="description-box">
                <strong>DIAGNÓSTICO / OBSERVACIONES:</strong><br>
                {{ $servicio->descripcion }}
            </div>

            <table class="info-grid">
                <tr>
                    <td width="33%">
                        <div class="info-label">COSTO TOTAL</div>
                        <div class="info-value text-cyan" style="font-size: 22px; font-weight: bold;">Bs
                            {{ number_format($servicio->costo_servicio, 2) }}</div>
                    </td>
                    <td width="33%">
                        <div class="info-label">INGRESO</div>
                        <div class="info-value">
                            {{ \Carbon\Carbon::parse($servicio->fecha_agendada)->format('d/m/Y H:i') }}</div>
                    </td>
                    <td width="33%">
                        <div class="info-label">ENTREGA FINAL</div>
                        <div class="info-value">
                            {{ $servicio->fecha_finalizacion ? \Carbon\Carbon::parse($servicio->fecha_finalizacion)->format('d/m/Y H:i') : 'Pendiente' }}
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    @php
        $evidenciaImagenes = $evidenciaImagenes ?? [];
        $evidenciasParaPdf = $servicio->evidencias->filter(
            fn ($evidencia) => isset($evidenciaImagenes[$evidencia->id])
        );
    @endphp
    @if ($evidenciasParaPdf->isNotEmpty())
        <div class="page-break"></div>

        <div class="page">
            <h3 style="color: #0f172a; border-left: 4px solid #06b6d4; padding-left: 10px;">Evidencias de Trabajo</h3>

            <table width="100%" style="border-collapse: separate; border-spacing: 10px;">
                @foreach ($evidenciasParaPdf->chunk(2) as $chunk)
                    <tr>
                        @foreach ($chunk as $evidencia)
                            <td class="evidence-card">
                                <img src="{{ $evidenciaImagenes[$evidencia->id] }}" class="img-evidence">
                                <div class="evidence-desc">
                                    <strong>{{ $evidencia->created_at->format('d/m/Y H:i') }}</strong><br>
                                    {{ $evidencia->descripcion_progreso ?? 'Sin descripción' }}
                                </div>
                            </td>
                        @endforeach
                        @if ($chunk->count() === 1)
                            <td width="50%"></td>
                        @endif
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

</body>

</html>
