@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="shape-blob" style="bottom: -100px; right: -100px; background: rgba(6, 182, 212, 0.1);"></div>

        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title">NUESTROS <span class="text-cyan">SERVICIOS</span></h1>
                    <p class="lead opacity-75 mt-4 text-white">
                        En <strong>CJCOMP</strong>, transformamos problemas técnicos en soluciones duraderas.
                        Calidad, rapidez y garantía en cada reparación.
                    </p>

                    <div class="mt-5">
                        <a href="{{ auth()->check() && auth()->user()->hasRole('cliente') ? route('public.servicios.create') : route('login', ['redirect' => route('public.servicios.create', [], false)]) }}"
                            class="btn btn-info btn-lg px-5 mr-md-3 mb-3 shadow-sm text-white font-weight-bold"
                            style="border-radius: 30px;">
                            <i class="bi bi-calendar-plus mr-2"></i> AGENDAR SERVICIO
                        </a>
                        <a href="{{ auth()->check() && auth()->user()->hasRole('cliente') ? route('public.servicios.mine') : route('login', ['redirect' => route('public.servicios.mine', [], false)]) }}"
                            class="btn btn-outline-light btn-lg px-5 mb-3" style="border-radius: 30px; opacity: 0.9;">
                            <i class="bi bi-eye mr-2"></i> VER MI SERVICIO
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <br><br>
    <section class="container mt-5">
        <div class="row justify-content-center">

            <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="100">
                <div class="feature-card p-4 text-center">
                    <div class="icon-box mx-auto"><i class="bi bi-search"></i></div>
                    <h5 class="font-weight-bold text-white">Diagnostico</h5>
                    <p class="text-muted small">Realizamos un diagnostico completo de tu equipo para identificar el problema.</p>
                </div>
            </div>

            <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="200">
                <div class="feature-card p-4 text-center">
                    <div class="icon-box mx-auto"><i class="bi bi-gear"></i></div>
                    <h5 class="font-weight-bold text-white">Reparación</h5>
                    <p class="text-muted small">Realizamos reparaciones de equipos electrónicos con garantía.</p>
                </div>
            </div>

            <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="300">
                <div class="feature-card p-4 text-center">
                    <div class="icon-box mx-auto"><i class="bi bi-tools"></i></div>
                    <h5 class="font-weight-bold text-white">Mantenimiento</h5>
                    <p class="text-muted small">Mantenimiento preventivo y correctivo de equipos electrónicos.</p>
                </div>
            </div>
        </div>

        <div class="row mt-5 py-5 align-items-center">
            <div class="col-md-6" data-aos="fade-right">
                <h2 class="font-weight-bold text-white">Excelencia Técnica en <span class="text-info">El Alto - La Ceja</span></h2>
                <p class="mt-4 text-white">
                    No somos solo un taller, somos tu aliado tecnológico. Realizar tu mantenimiento con nosotros significa:
                </p>
                <ul class="list-unstyled mt-4">
                    <li class="mb-3 d-flex align-items-center">
                        <i class="bi bi-patch-check-fill text-info mr-3" style="font-size: 1.5rem;"></i>
                        <span class="text-white">Uso exclusivo de repuestos originales o certificados.</span>
                    </li>
                    <li class="mb-3 d-flex align-items-center">
                        <i class="bi bi-patch-check-fill text-info mr-3" style="font-size: 1.5rem;"></i>
                        <span class="text-white">Limpieza profunda de equipos electrónicos y de equipos de computo.</span>
                    </li>
                    <li class="mb-3 d-flex align-items-center">
                        <i class="bi bi-patch-check-fill text-info mr-3" style="font-size: 1.5rem;"></i>
                        <span class="text-white">Actualizacion y soporte constante segun lo requiera el cliente.    </span>
                    </li>
                    <li class="mb-3 d-flex align-items-center">
                        <i class="bi bi-patch-check-fill text-info mr-3" style="font-size: 1.5rem;"></i>
                        <span class="text-white">Evidencias y reportes del servicio realizado.</span>
                    </li>
                </ul>
            </div>

            <div class="col-md-6 text-center" data-aos="fade-left">
                <div class="card p-5 rounded-lg shadow-lg border-0">
                    <div class="icon-box mx-auto mb-3"
                        style="width: 80px; height: 80px; background: rgba(6, 182, 212, 0.1);">
                        <i class="bi bi-tools" style="font-size: 2.5rem;"></i>
                    </div>
                    <h4 class="text-white font-weight-bold">¿Listo para reparar?</h4>
                    <p class="text-muted small mb-4">Agenda tu cita hoy mismo y recibe un diagnóstico gratuito en tu primera
                        visita.</p>
                    <a href="https://wa.me/{{ preg_replace('/\\D+/', '', (string) config('company.whatsapp')) }}" class="btn btn-info btn-block text-white font-weight-bold py-3"
                        style="border-radius: 15px;">
                        <i class="bi bi-whatsapp mr-2"></i> CONSULTA POR WHATSAPP
                    </a>
                </div>
            </div>
        </div>
    </section>

    <br><br>
@endsection
