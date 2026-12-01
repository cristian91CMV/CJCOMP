@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top:-100px; left:-100px;"></div>
        <div class="container-fluid px-3 px-md-4">
            <div class="row align-items-center">
                <div class="col-12 col-md-8 hero-content" data-aos="fade-right">
                    <h1 class="hero-title">
                        Analítica <span class="text-cyan">Avanzada</span>
                    </h1>
                    <p class="lead opacity-75 mt-2 mt-md-3 text-white">
                        Visualiza métricas clave del negocio
                    </p>
                </div>
            </div>
        </div>
    </div>

    <section class="container-fluid px-3 px-md-4 mt-n5 pb-4 pb-md-5">

        <!-- Gráfico 1: Ventas de Productos Mensuales y Anuales -->
        <div class="row mb-4" data-aos="fade-up">
            <div class="col-12">
                <div class="card feature-card p-4">
                    <h4 class="text-white mb-4">
                        <i class="bi bi-graph-up text-cyan"></i> Ventas de Productos
                    </h4>
                    <div style="height: 350px;">
                        <canvas id="chartVentas"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráfico 2: Servicios Agendados vs Finalizados -->
        <div class="row mb-4" data-aos="fade-up" data-aos-delay="100">
            <div class="col-12">
                <div class="card feature-card p-4">
                    <h4 class="text-white mb-4">
                        <i class="bi bi-tools text-cyan"></i> Servicios: Agendados vs Finalizados
                    </h4>
                    <div style="height: 350px;">
                        <canvas id="chartServicios"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráfico 3: Registros de Clientes -->
        <div class="row mb-4" data-aos="fade-up" data-aos-delay="200">
            <div class="col-12">
                <div class="card feature-card p-4">
                    <h4 class="text-white mb-4">
                        <i class="bi bi-people-fill text-cyan"></i> Registros de Clientes
                    </h4>
                    <div style="height: 350px;">
                        <canvas id="chartClientes"></canvas>
                    </div>
                </div>
            </div>
        </div>

    </section>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const datosVentas = {!! json_encode($ventasProductos, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
        const datosServicios = {!! json_encode($serviciosData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
        const datosClientes = {!! json_encode($clientesData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};

        console.log('Datos Ventas:', datosVentas);
        console.log('Datos Servicios:', datosServicios);
        console.log('Datos Clientes:', datosClientes);
    </script>
    <script src="{{ asset('js/charts.js') }}"></script>
@endsection
