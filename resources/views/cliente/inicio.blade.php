@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container-fluid px-3 px-md-4">
            <div class="row align-items-center">
                <div class="col-12 col-md-8 hero-content" data-aos="fade-right">
                    <h1 class="hero-title">BIENVENIDO, <span
                            class="text-cyan text-uppercase">{{ auth()->user()->name }}</span></h1>
                    <p class="lead opacity-75 mt-2 mt-md-3 text-white">
                        Desde aquí puedes ver nuestro catálogo de productos y solicitar servicios técnicos.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <section class="container-fluid px-3 px-md-4 mt-n5 pb-4 pb-md-5">
        <div class="row">
            <div class="col-12 col-md-6 mb-3 mb-md-4" data-aos="fade-up">
                <div class="card feature-card p-3 p-md-4 h-100">
                    <div class="d-flex align-items-center mb-3">
                        <i class="bi bi-cpu text-cyan h2 mr-2 mr-md-3"></i>
                        <h3 class="text-white mb-0">Ver Productos</h3>
                    </div>
                    <p class="text-muted">Explora nuestro catalogo de productos.</p>
                    <a href="{{ route('public.productos') }}" class="btn btn-outline-info rounded-pill mt-2">
                        Ir al catálogo
                    </a>
                </div>
            </div>

            <div class="col-12 col-md-6 mb-3 mb-md-4" data-aos="fade-up" data-aos-delay="100">
                <div class="card feature-card p-3 p-md-4 h-100">
                    <div class="d-flex align-items-center mb-3">
                        <i class="bi bi-tools text-cyan h2 mr-2 mr-md-3"></i>
                        <h3 class="text-white mb-0">Nuestros Servicios</h3>
                    </div>
                    <p class="text-muted">Agenda tus servicios técnicos y mira el estado de tus servicios.</p>
                    <a href="{{ route('public.servicios') }}" class="btn btn-outline-info rounded-pill mt-2">
                        Ver servicios
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
