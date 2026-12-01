@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title"><span class="text-cyan">Kardex de inventario</span></h1>
                    <p class="lead opacity-75 mt-4 text-white">Historial de entradas, salidas y ajustes de productos.</p>
                </div>
            </div>
        </div>
    </div>

    <section class="container mt-n5 pb-5">
        <div class="row">
            <div class="col-12" data-aos="fade-up">
                <div class="card shadow-lg border-0" style="border-radius: 20px; overflow: hidden;">
                    <div class="card-header bg-white py-4">
                        <h4 class="mb-0 font-weight-bold text-dark">
                            <i class="bi bi-arrow-left-right text-info mr-2"></i>
                            Movimientos de inventario
                        </h4>
                    </div>
                    <div class="card-body p-0">
                        <div class="p-4">
                            <livewire:admin.kardex-table />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
