@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <style>
        .service-booking {
            --booking-cyan: #22d3ee;
        }

        .service-booking .booking-hero {
            padding: 64px 0 96px;
        }

        .service-booking .booking-kicker {
            color: var(--booking-cyan);
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
        }

        .service-booking .booking-shell {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 22px;
            box-shadow: 0 22px 55px rgba(15, 23, 42, .12);
            overflow: hidden;
        }

        .service-booking .booking-aside {
            background: linear-gradient(155deg, #0f172a, #123968);
            color: #fff;
            height: 100%;
            padding: clamp(24px, 4vw, 42px);
        }

        .service-booking .aside-icon {
            align-items: center;
            background: rgba(34, 211, 238, .13);
            border: 1px solid rgba(34, 211, 238, .27);
            border-radius: 17px;
            color: var(--booking-cyan);
            display: inline-flex;
            font-size: 1.6rem;
            height: 60px;
            justify-content: center;
            width: 60px;
        }

        .service-booking .booking-step {
            align-items: flex-start;
            display: flex;
            margin-top: 24px;
        }

        .service-booking .step-number {
            align-items: center;
            background: rgba(34, 211, 238, .14);
            border-radius: 50%;
            color: var(--booking-cyan);
            display: inline-flex;
            flex: 0 0 30px;
            font-size: .82rem;
            font-weight: 700;
            height: 30px;
            justify-content: center;
            margin-right: 12px;
        }

        .service-booking .step-copy {
            color: #cbd5e1;
            font-size: .88rem;
        }

        .service-booking .booking-form {
            padding: clamp(24px, 4vw, 42px);
        }

        .service-booking .booking-label {
            color: #1e293b;
            font-size: .9rem;
            font-weight: 700;
        }

        .service-booking .booking-label .required {
            color: #dc3545;
        }

        .service-booking .input-group-text {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #0891b2;
        }

        .service-booking .form-control {
            border-color: #cbd5e1;
            min-height: 46px;
        }

        .service-booking textarea.form-control {
            min-height: 132px;
            resize: vertical;
        }

        .service-booking .form-control:focus {
            border-color: #06b6d4;
            box-shadow: 0 0 0 .2rem rgba(6, 182, 212, .14);
        }

        .service-booking .field-help {
            color: #64748b;
            font-size: .8rem;
        }

        .service-booking .booking-notice {
            background: #ecfeff;
            border: 1px solid #bae6fd;
            border-radius: 12px;
            color: #155e75;
            font-size: .85rem;
            padding: 13px 15px;
        }

        .service-booking .booking-submit {
            min-height: 48px;
        }

        @media (max-width: 767.98px) {
            .service-booking .booking-hero {
                padding: 45px 0 82px;
            }
        }
    </style>

    <div class="service-booking">
        <section class="hero-custom booking-hero">
            <div class="shape-blob" style="top: -90px; right: -80px;"></div>
            <div class="container position-relative">
                <div class="row align-items-end">
                    <div class="col-lg-8" data-aos="fade-right">
                        <span class="booking-kicker">Soporte técnico CJCOMP</span>
                        <h1 class="hero-title mt-2">AGENDA TU <span class="text-cyan">SERVICIO</span></h1>
                        <p class="lead text-white opacity-75 mb-0">
                            Cuéntanos qué necesita tu equipo y elige cuándo deseas traerlo al local.
                        </p>
                    </div>
                    <div class="col-lg-4 mt-4 mt-lg-0 text-lg-right" data-aos="fade-left">
                        <a href="{{ route('public.servicios.mine') }}" class="btn btn-outline-light rounded-pill px-4">
                            <i class="bi bi-arrow-left mr-1"></i> Mis servicios
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <main class="container mt-n5 pb-5">
            <div class="booking-shell" data-aos="fade-up">
                <div class="row no-gutters">
                    <aside class="col-lg-4">
                        <div class="booking-aside">
                            <span class="aside-icon"><i class="bi bi-tools"></i></span>
                            <h2 class="h4 font-weight-bold mt-4">Un buen diagnóstico empieza aquí</h2>
                            <p class="text-white-50 mb-0">
                                Comparte la información que tengas. Nuestro equipo revisará tu solicitud y actualizará el seguimiento.
                            </p>

                            <div class="booking-step">
                                <span class="step-number">1</span>
                                <div>
                                    <div class="font-weight-bold">Identifica tu equipo</div>
                                    <div class="step-copy">Indica el tipo de equipo y, si puedes, su marca o modelo.</div>
                                </div>
                            </div>
                            <div class="booking-step">
                                <span class="step-number">2</span>
                                <div>
                                    <div class="font-weight-bold">Describe la falla</div>
                                    <div class="step-copy">Cuéntanos qué ocurre y cuándo comenzó el problema.</div>
                                </div>
                            </div>
                            <div class="booking-step">
                                <span class="step-number">3</span>
                                <div>
                                    <div class="font-weight-bold">Elige una fecha</div>
                                    <div class="step-copy">Selecciona el día en que deseas traerlo al local.</div>
                                </div>
                            </div>

                            <div class="booking-notice mt-4">
                                <i class="bi bi-info-circle-fill mr-1"></i>
                                La fecha es una solicitud de agenda; podrás consultar las actualizaciones desde <strong>Mis servicios</strong>.
                            </div>
                        </div>
                    </aside>

                    <div class="col-lg-8">
                        <div class="booking-form">
                            <div class="d-flex align-items-start justify-content-between mb-4">
                                <div>
                                    <h2 class="h4 font-weight-bold text-dark mb-1">Datos de la solicitud</h2>
                                    <p class="text-muted mb-0">Completa los campos para registrar tu equipo.</p>
                                </div>
                                <span class="text-muted small"><span class="text-danger">*</span> Obligatorio</span>
                            </div>

                            @if ($errors->any())
                                <div class="alert alert-danger" role="alert">
                                    <div class="font-weight-bold mb-1">
                                        <i class="bi bi-exclamation-circle-fill mr-1"></i> Revisa la información ingresada
                                    </div>
                                    <ul class="mb-0 pl-4">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('public.servicios.store') }}">
                                @csrf

                                <div class="form-group mb-4">
                                    <label for="nombre_servicio" class="booking-label">
                                        Equipo o tipo de servicio <span class="required">*</span>
                                    </label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="bi bi-laptop"></i></span>
                                        </div>
                                        <input
                                            id="nombre_servicio"
                                            type="text"
                                            name="nombre_servicio"
                                            value="{{ old('nombre_servicio') }}"
                                            class="form-control @error('nombre_servicio') is-invalid @enderror"
                                            placeholder="Ej.: Laptop ASUS VivoBook"
                                            maxlength="255"
                                            autocomplete="off"
                                            required
                                            aria-describedby="nombre-servicio-ayuda"
                                        >
                                    </div>
                                    <small id="nombre-servicio-ayuda" class="field-help">
                                        Incluye marca y modelo si los conoces.
                                    </small>
                                    @error('nombre_servicio')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group mb-4">
                                    <label for="descripcion" class="booking-label">¿Qué problema presenta?</label>
                                    <textarea
                                        id="descripcion"
                                        name="descripcion"
                                        class="form-control @error('descripcion') is-invalid @enderror"
                                        rows="5"
                                        placeholder="Describe las fallas, mensajes que aparecen o cualquier detalle que ayude al diagnóstico..."
                                        aria-describedby="descripcion-ayuda"
                                    >{{ old('descripcion') }}</textarea>
                                    <small id="descripcion-ayuda" class="field-help">
                                        Por ejemplo: cuándo comenzó, si sufrió algún golpe o qué intentaste hacer.
                                    </small>
                                    @error('descripcion')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group mb-4">
                                    <label for="fecha_agendada" class="booking-label">
                                        Fecha en que deseas traer el equipo <span class="required">*</span>
                                    </label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="bi bi-calendar-event"></i></span>
                                        </div>
                                        <input
                                            id="fecha_agendada"
                                            type="date"
                                            name="fecha_agendada"
                                            value="{{ old('fecha_agendada') }}"
                                            min="{{ today()->toDateString() }}"
                                            max="{{ today()->addYear()->toDateString() }}"
                                            class="form-control @error('fecha_agendada') is-invalid @enderror"
                                            required
                                        >
                                    </div>
                                    <small class="field-help">Selecciona el día que te resulte conveniente.</small>
                                    @error('fecha_agendada')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center border-top pt-4 mt-4">
                                    <a href="{{ route('public.servicios.mine') }}" class="text-muted mb-3 mb-sm-0">
                                        Cancelar y volver
                                    </a>
                                    <button type="submit" class="btn btn-info text-white rounded-pill px-4 font-weight-bold shadow-sm booking-submit">
                                        <i class="bi bi-calendar2-check mr-1"></i> Enviar solicitud
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
@endsection
