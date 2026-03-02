@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top:-100px; left:-100px;"></div>
        <div class="container-fluid px-3 px-md-4">
            <div class="row align-items-center">
                <div class="col-12 col-md-8 hero-content" data-aos="fade-right">
                    <h1 class="hero-title">
                        Dashboard <span class="text-cyan">Admin</span>
                    </h1>
                    <p class="lead opacity-75 mt-2 mt-md-3 text-white">
                        Control general del sistema CJ COMP
                    </p>
                </div>
            </div>
        </div>
    </div>

    <section class="container-fluid px-3 px-md-4 mt-n5 pb-4 pb-md-5">

        {{-- KPIs --}}
        <div class="row mb-3 mb-md-4">
            <div class="col-6 col-md-6 col-lg-3 mb-3 mb-md-4" data-aos="fade-up">
                <div class="card feature-card text-center p-3 p-md-4">
                    <i class="bi bi-people-fill text-cyan h3 h4-md"></i>
                    <h4 class="text-white mt-2 mt-md-3">Clientes</h4>
                    <h2 class="text-info font-weight-bold">{{ $totalClientes }}</h2>
                </div>
            </div>

            <div class="col-6 col-md-6 col-lg-3 mb-3 mb-md-4" data-aos="fade-up" data-aos-delay="100">
                <div class="card feature-card text-center p-3 p-md-4">
                    <i class="bi bi-tools text-cyan h3 h4-md"></i>
                    <h4 class="text-white mt-2 mt-md-3">Servicios</h4>
                    <h2 class="text-info font-weight-bold">{{ $totalServicios }}</h2>
                </div>
            </div>

            <div class="col-6 col-md-6 col-lg-3 mb-3 mb-md-4" data-aos="fade-up" data-aos-delay="200">
                <div class="card feature-card text-center p-3 p-md-4">
                    <i class="bi bi-box-seam text-cyan h3 h4-md"></i>
                    <h4 class="text-white mt-2 mt-md-3">Productos</h4>
                    <h2 class="text-info font-weight-bold">{{ $totalProductos }}</h2>
                </div>
            </div>

            <div class="col-6 col-md-6 col-lg-3 mb-3 mb-md-4" data-aos="fade-up" data-aos-delay="300">
                <div class="card feature-card text-center p-3 p-md-4">
                    <i class="bi bi-exclamation-triangle text-warning h3 h4-md"></i>
                    <h4 class="text-white mt-2 mt-md-3">Stock Bajo</h4>
                    <h2 class="text-warning font-weight-bold">{{ $stockBajo }}</h2>
                </div>
            </div>
        </div>

        {{-- Accesos rápidos --}}
        <div class="row mt-3 mt-md-4">
            <div class="col-12 col-sm-6 col-lg-4 mb-3 mb-md-4" data-aos="fade-up">
                <a href="{{ url('admin/clientes') }}" class="card feature-card p-3 p-md-4 d-block h-100">
                    <h5 class="text-white font-weight-bold">Gestión de Clientes</h5>
                    <p class="text-muted small">Crear, editar y administrar clientes.</p>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-lg-4 mb-3 mb-md-4" data-aos="fade-up" data-aos-delay="100">
                <a href="{{ url('admin/servicios') }}" class="card feature-card p-3 p-md-4 d-block h-100">
                    <h5 class="text-white font-weight-bold">Servicios Técnicos</h5>
                    <p class="text-muted small">Control de reparaciones y trabajos.</p>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-lg-4 mb-3 mb-md-4" data-aos="fade-up" data-aos-delay="200">
                <a href="{{ url('admin/productos') }}" class="card feature-card p-3 p-md-4 d-block h-100">
                    <h5 class="text-white font-weight-bold">Inventario</h5>
                    <p class="text-muted small">Gestión de productos y stock.</p>
                </a>
            </div>
        </div>

    </section>
@endsection
