@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')
    @include('components.alert')
    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="shape-blob" style="bottom: -100px; right: -100px; background: rgba(255,255,255,0.05);"></div>
        <div class="container-fluid px-3 px-md-4">
            <div class="row align-items-center">
                <div class="col-12 col-lg-7 col-md-6 hero-content mb-4 mb-md-0" data-aos="fade-right">
                    <h1 class="hero-title">BIENVENIDO A <br><span class="text-cyan">CJ COMP</span></h1>
                    <p class="lead opacity-75 mt-3 mt-md-4">
                        Nosotros potenciamos tu productividad con soluciones tecnológicas.
                        Somos especialistas en servicio técnico y ventas de productos de computación.
                    </p>
                    <div class="mt-4 mt-md-5 d-flex flex-column flex-sm-row gap-2 gap-md-3">
                        <a href="#modulos"
                            class="btn btn-info btn-lg px-3 px-md-4 shadow-sm text-white font-weight-bold">Explorar
                            Módulos</a>
                        <a href="#" class="btn btn-outline-light btn-lg px-3 px-md-4 opacity-75">Soporte Técnico</a>
                    </div>
                </div>
                <div class="col-12 col-lg-5 col-md-6 d-none d-lg-flex text-center justify-content-center"
                    data-aos="zoom-in">
                    <div
                        class="p-3 p-md-4 border border-secondary rounded-circle d-inline-flex align-items-center justify-content-center">
                        <img src="{{ asset('assets/img/misc/Cheddar Gothic Serif.png') }}" alt="CJ COMP"
                            class="img-fluid rounded-circle" style="max-width: clamp(150px, 30vw, 250px);">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section id="modulos" class="container-fluid px-3 px-md-4 mt-n5 pb-3 pb-md-4">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-6 col-md-5 col-lg-4 mb-4" data-aos="fade-up" data-aos-delay="100">
                <div class="card feature-card p-4 h-100 border-top border-info" style="border-width: 3px !important;">
                    <div class="icon-box bg-slate-800 rounded-lg mb-3 shadow-inner">
                        <i class="bi bi-box-seam h3 text-cyan"></i>
                    </div>
                    <h4 class="font-weight-bold text-white mb-3">Productos</h4>
                    <p class="text-white-50 mb-4">Encuentra los mejores productos para tus necesidades. Calidad y garantía
                        en cada componente.</p>
                    <a href="{{ route('public.productos') }}"
                        class="btn btn-outline-info btn-block mt-auto font-weight-bold">
                        Explorar Catálogo <i class="bi bi-arrow-right ml-2"></i>
                    </a>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-md-5 col-lg-4 mb-4" data-aos="fade-up" data-aos-delay="200">
                <div class="card feature-card p-4 h-100 border-top border-info" style="border-width: 3px !important;">
                    <div class="icon-box bg-slate-800 rounded-lg mb-3 shadow-inner">
                        <i class="bi bi-tools h3 text-cyan"></i>
                    </div>
                    <h4 class="font-weight-bold text-white mb-3">Servicios</h4>
                    <p class="text-white-50 mb-4">Agenda tus servicios técnicos y mira el estado de tus servicios en tiempo
                        real.</p>
                    <a href="{{ route('public.servicios') }}"
                        class="btn btn-outline-info btn-block mt-auto font-weight-bold">
                        Ver Servicios <i class="bi bi-arrow-right ml-2"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="row mt-5 pt-4">
            <div class="col-12 mb-4 text-center" data-aos="fade-up">
                <h6 class="text-cyan text-uppercase font-weight-bold tracking-widest">Nuestros Logros</h6>
                <h2 class="text-white font-weight-bold">Impacto que nos Respalda</h2>
            </div>
            <div class="col-12 col-md-4 mb-4" data-aos="zoom-in" data-aos-delay="100">
                <div class="card bg-slate-900 border-0 p-4 text-center rounded-xl shadow-lg transition-all hover-translate-y-n2">
                    <div class="display-4 text-cyan font-weight-bold mb-1" id="count1">0</div>
                    <p class="text-white-50 small mb-0 font-weight-bold text-uppercase">Dispositivos Reparados</p>
                </div>
            </div>
            <div class="col-12 col-md-4 mb-4" data-aos="zoom-in" data-aos-delay="200">
                <div class="card bg-slate-900 border-0 p-4 text-center rounded-xl shadow-lg transition-all hover-translate-y-n2">
                    <div class="display-4 text-cyan font-weight-bold mb-1" id="count2">0</div>
                    <p class="text-white-50 small mb-0 font-weight-bold text-uppercase">Servicios Finalizados</p>
                </div>
            </div>
            <div class="col-12 col-md-4 mb-4" data-aos="zoom-in" data-aos-delay="300">
                <div class="card bg-slate-900 border-0 p-4 text-center rounded-xl shadow-lg transition-all hover-translate-y-n2">
                    <div class="display-4 text-cyan font-weight-bold mb-1" id="count3">0</div>
                    <p class="text-white-50 small mb-0 font-weight-bold text-uppercase">Productos Vendidos</p>
                </div>
            </div>
        </div>

        <div class="row mt-4 mt-md-5 py-5 align-items-center">
            <div class="col-12 col-lg-6 mb-5 mb-lg-0" data-aos="fade-right">
                <div class="p-2 border-left border-info pl-4" style="border-width: 4px !important;">
                    <h2 class="font-weight-bold text-white mb-4">¿Por qué elegir <span class="text-info">CJ COMP</span>?
                    </h2>
                    <p class="text-white-50 lead mb-4">Desde El Alto - La Paz, ofrecemos un servicio técnico especializado
                        en computación y ventas de productos de computo con los más altos estándares.</p>
                </div>

                <div class="row mt-4">
                    <div class="col-sm-6 mb-3">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-check-circle-fill text-info mr-3 h4 mb-0"></i>
                            <span class="text-white">Precios accesibles</span>
                        </div>
                    </div>
                    <div class="col-sm-6 mb-3">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-check-circle-fill text-info mr-3 h4 mb-0"></i>
                            <span class="text-white">Servicio de calidad</span>
                        </div>
                    </div>
                    <div class="col-sm-6 mb-3">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-check-circle-fill text-info mr-3 h4 mb-0"></i>
                            <span class="text-white">Soporte técnico</span>
                        </div>
                    </div>
                    <div class="col-sm-6 mb-3">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-check-circle-fill text-info mr-3 h4 mb-0"></i>
                            <span class="text-white">Productos de calidad</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-6 text-center" data-aos="fade-left">
                <div class="position-relative d-inline-block">
                    <div class="shape-blob" style="top: 10%; right: 10%; background: rgba(34, 211, 238, 0.2);"></div>
                    <img src="{{ asset('assets/img/misc/Cheddar Gothic Serif.png') }}" alt="Garantía CJ COMP"
                        class="img-fluid rounded-circle shadow-2xl border border-secondary p-4 bg-slate-900"
                        style="max-width: 350px;">
                    <div class="position-absolute text-white p-3 rounded-circle shadow-lg d-flex flex-column justify-content-center align-items-center"
                        style="bottom: 10px; right: 10px; width: 100px; height: 100px; border: 4px solid #0f172a; background: linear-gradient(135deg, #FFE76E, #DB9A0D, #EDD853);">
                        <span class="h4 font-weight-bold mb-0">100%</span>
                        <small class="small">Garantía</small>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/countup.js@2.8.0/dist/countUp.umd.js"></script>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // 1. Definir los contadores pero NO iniciarlos todavía
            function setupCounters() {
                const lib = window.countUp ? window.countUp.CountUp : window.CountUp;
                if (typeof lib !== 'function') return null;

                const c1 = new lib("count1", 500, { prefix: '+', duration: 3 });
                const c2 = new lib("count2", 1.2, { prefix: '+', suffix: 'k', decimalPlaces: 1, duration: 3 });
                const c3 = new lib("count3", 3, { prefix: '+', suffix: 'k', duration: 3 });

                return [c1, c2, c3];
            }

            // 2. Configurar el Observador
            const target = document.getElementById('count1'); // Observamos el primer número
            
            const observer = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        // Si el elemento es visible, inicializamos y arrancamos
                        const counters = setupCounters();
                        if (counters) {
                            counters.forEach(c => {
                                if (!c.error) c.start();
                            });
                            // Dejamos de observar para que no se repita la animación al subir y bajar
                            observer.unobserve(entry.target);
                        }
                    }
                });
            }, {
                threshold: 0.5 // Se dispara cuando el 50% del elemento es visible
            });

            if (target) {
                observer.observe(target);
            }
        });
    </script>
@endsection