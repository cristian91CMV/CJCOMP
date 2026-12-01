@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <style>
        .my-services-page {
            --service-cyan: #22d3ee;
            --service-ink: #0f172a;
        }

        .my-services-page .services-hero {
            padding: 68px 0 100px;
        }

        .my-services-page .hero-copy {
            max-width: 720px;
        }

        .my-services-page .hero-kicker {
            color: var(--service-cyan);
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
        }

        .my-services-page .summary-card {
            background: rgba(15, 23, 42, .94);
            border: 1px solid rgba(34, 211, 238, .2);
            border-radius: 16px;
            color: #fff;
            height: 100%;
            padding: 18px 20px;
        }

        .my-services-page .summary-value {
            color: var(--service-cyan);
            font-size: 1.65rem;
            font-weight: 800;
            line-height: 1.1;
        }

        .my-services-page .summary-label {
            color: #cbd5e1;
            font-size: .82rem;
            margin-top: 6px;
        }

        .my-services-page .service-card {
            background: linear-gradient(145deg, #111e35, #0b1325);
            border: 1px solid rgba(148, 163, 184, .14);
            border-radius: 20px;
            color: #fff;
            display: block;
            height: 100%;
            padding: 22px;
            text-decoration: none;
            transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
        }

        .my-services-page .service-card:hover,
        .my-services-page .service-card:focus {
            border-color: rgba(34, 211, 238, .65);
            box-shadow: 0 18px 38px rgba(15, 23, 42, .2);
            color: #fff;
            outline: none;
            text-decoration: none;
            transform: translateY(-4px);
        }

        .my-services-page .service-icon {
            align-items: center;
            background: rgba(34, 211, 238, .12);
            border: 1px solid rgba(34, 211, 238, .22);
            border-radius: 14px;
            color: var(--service-cyan);
            display: inline-flex;
            font-size: 1.25rem;
            height: 48px;
            justify-content: center;
            width: 48px;
        }

        .my-services-page .service-meta {
            color: #cbd5e1;
            font-size: .85rem;
        }

        .my-services-page .service-description {
            color: #aebbd0;
            min-height: 42px;
        }

        .my-services-page .status-chip {
            border: 1px solid transparent;
            border-radius: 999px;
            display: inline-block;
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .04em;
            padding: 6px 10px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .my-services-page .status-pendiente { background: rgba(148, 163, 184, .14); border-color: rgba(148, 163, 184, .3); color: #e2e8f0; }
        .my-services-page .status-iniciado { background: rgba(59, 130, 246, .15); border-color: rgba(59, 130, 246, .3); color: #bfdbfe; }
        .my-services-page .status-en_progreso { background: rgba(245, 158, 11, .14); border-color: rgba(245, 158, 11, .35); color: #fde68a; }
        .my-services-page .status-completado { background: rgba(34, 197, 94, .14); border-color: rgba(34, 197, 94, .35); color: #bbf7d0; }
        .my-services-page .status-finalizado { background: rgba(6, 182, 212, .14); border-color: rgba(6, 182, 212, .35); color: #a5f3fc; }

        .my-services-page .progress-track {
            align-items: center;
            display: flex;
            margin: 20px 0 16px;
        }

        .my-services-page .progress-step {
            background: #334155;
            border: 2px solid #334155;
            border-radius: 50%;
            flex: 0 0 12px;
            height: 12px;
            position: relative;
            z-index: 1;
        }

        .my-services-page .progress-step.active {
            background: var(--service-cyan);
            border-color: var(--service-cyan);
            box-shadow: 0 0 0 4px rgba(34, 211, 238, .12);
        }

        .my-services-page .progress-line {
            background: #334155;
            flex: 1;
            height: 2px;
        }

        .my-services-page .progress-line.active {
            background: var(--service-cyan);
        }

        .my-services-page .history-note {
            background: rgba(148, 163, 184, .08);
            border-radius: 10px;
            color: #cbd5e1;
            font-size: .78rem;
            padding: 10px 12px;
        }

        .my-services-page .empty-state {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: clamp(32px, 6vw, 64px) 24px;
        }

        @media (max-width: 767.98px) {
            .my-services-page .services-hero {
                padding: 48px 0 84px;
            }

            .my-services-page .service-card {
                padding: 18px;
            }

            .my-services-page .summary-card {
                padding: 14px 8px;
                text-align: center;
            }

            .my-services-page .summary-label {
                font-size: .72rem;
            }
        }
    </style>

    <div class="my-services-page">
        <section class="hero-custom services-hero">
            <div class="shape-blob" style="top: -90px; right: -80px;"></div>
            <div class="container position-relative">
                <div class="row align-items-end">
                    <div class="col-lg-8 hero-copy" data-aos="fade-right">
                        <span class="hero-kicker">Soporte técnico CJCOMP</span>
                        <h1 class="hero-title mt-2">MIS <span class="text-cyan">SERVICIOS</span></h1>
                        <p class="lead text-white opacity-75 mb-0">
                            Revisa el avance, las fechas y el historial de atención de tus equipos.
                        </p>
                    </div>
                    <div class="col-lg-4 mt-4 mt-lg-0 text-lg-right" data-aos="fade-left">
                        <a href="{{ route('public.servicios') }}" class="btn btn-outline-light rounded-pill px-4 mr-2 mb-2">
                            <i class="bi bi-arrow-left mr-1"></i> Volver
                        </a>
                        <a href="{{ route('public.servicios.create') }}" class="btn btn-info text-white rounded-pill px-4 mb-2">
                            <i class="bi bi-plus-lg mr-1"></i> Nuevo servicio
                        </a>
                    </div>
                </div>

                <div class="row mt-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="col-4 col-md-4 mb-2">
                        <div class="summary-card">
                            <div class="summary-value">{{ $resumen['total'] }}</div>
                            <div class="summary-label">Servicios registrados</div>
                        </div>
                    </div>
                    <div class="col-4 col-md-4 mb-2">
                        <div class="summary-card">
                            <div class="summary-value">{{ $resumen['enCurso'] }}</div>
                            <div class="summary-label">En seguimiento</div>
                        </div>
                    </div>
                    <div class="col-4 col-md-4 mb-2">
                        <div class="summary-card">
                            <div class="summary-value">{{ $resumen['finalizados'] }}</div>
                            <div class="summary-label">Completados</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <main class="container mt-n5 pb-5">
            @if (session('success'))
                <div class="alert alert-success shadow-sm" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger shadow-sm" role="alert">{{ session('error') }}</div>
            @endif

            <div class="mb-3">
                <h2 class="h4 font-weight-bold text-dark mb-1">Tu historial de atención</h2>
                <p class="text-muted mb-0">Selecciona un servicio para consultar su avance y actualizaciones.</p>
            </div>

            @if ($servicios->isEmpty())
                <div class="empty-state text-center shadow-sm" data-aos="fade-up">
                    <div class="service-icon mx-auto mb-3"><i class="bi bi-tools"></i></div>
                    <h3 class="h5 font-weight-bold text-dark">Aún no tienes servicios registrados</h3>
                    <p class="text-muted mb-4">Cuando agendes una atención técnica, podrás seguirla desde aquí.</p>
                    <a href="{{ route('public.servicios.create') }}" class="btn btn-info text-white rounded-pill px-4">
                        <i class="bi bi-calendar-plus mr-1"></i> Agendar servicio
                    </a>
                </div>
            @else
                @php
                    $pasos = ['pendiente', 'iniciado', 'en_progreso', 'completado', 'finalizado'];
                    $etiquetasEstado = [
                        'pendiente' => 'Pendiente',
                        'iniciado' => 'Iniciado',
                        'en_progreso' => 'En progreso',
                        'completado' => 'Completado',
                        'finalizado' => 'Finalizado',
                    ];
                @endphp

                <div class="row">
                    @foreach ($servicios as $index => $servicio)
                        @php
                            $pasoActual = array_search($servicio->estado, $pasos, true);
                            $pasoActual = $pasoActual === false ? 0 : $pasoActual;
                            $ultimoEvento = $servicio->historial->first();
                        @endphp
                        <div class="col-lg-6 mb-4" data-aos="fade-up" data-aos-delay="{{ min($index * 70, 280) }}">
                            <a href="{{ route('public.servicios.show', $servicio->id) }}" class="service-card">
                                <div class="d-flex align-items-start justify-content-between">
                                    <div class="d-flex align-items-center mr-3">
                                        <span class="service-icon mr-3"><i class="bi bi-laptop"></i></span>
                                        <div>
                                            <span class="service-meta">Servicio #{{ $servicio->id }}</span>
                                            <h3 class="h5 font-weight-bold mb-0 mt-1">{{ $servicio->nombre_servicio }}</h3>
                                        </div>
                                    </div>
                                    <span class="status-chip status-{{ $servicio->estado }}">
                                        {{ $etiquetasEstado[$servicio->estado] ?? ucfirst($servicio->estado) }}
                                    </span>
                                </div>

                                @if ($servicio->trashed())
                                    <div class="mt-3">
                                        <span class="status-chip status-pendiente"><i class="bi bi-archive mr-1"></i> Archivado</span>
                                    </div>
                                @endif

                                <p class="service-description mt-3 mb-0">
                                    {{ Str::limit($servicio->descripcion ?: 'Sin descripción adicional.', 115) }}
                                </p>

                                <div class="progress-track" aria-label="Progreso del servicio">
                                    @foreach ($pasos as $paso)
                                        @php $pasoIndex = $loop->index; @endphp
                                        <span class="progress-step {{ $pasoIndex <= $pasoActual ? 'active' : '' }}"></span>
                                        @if (! $loop->last)
                                            <span class="progress-line {{ $pasoIndex < $pasoActual ? 'active' : '' }}"></span>
                                        @endif
                                    @endforeach
                                </div>

                                <div class="d-flex justify-content-between flex-wrap service-meta">
                                    <span><i class="bi bi-calendar3 text-cyan mr-1"></i> Agendado:
                                        {{ $servicio->fecha_agendada?->format('d/m/Y') ?? 'Sin fecha' }}</span>
                                    <span class="font-weight-bold text-white mt-1 mt-sm-0">
                                        Bs {{ number_format((float) $servicio->costo_servicio, 2) }}
                                    </span>
                                </div>

                                @if ($ultimoEvento)
                                    <div class="history-note mt-3">
                                        <i class="bi bi-clock-history text-cyan mr-1"></i>
                                        {{ $ultimoEvento->evento_label }}
                                        <span class="text-muted">· {{ $ultimoEvento->created_at?->format('d/m/Y H:i') }}</span>
                                    </div>
                                @endif

                                <div class="text-cyan small font-weight-bold mt-3">
                                    Ver seguimiento <i class="bi bi-arrow-right ml-1"></i>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </main>
    </div>
@endsection
