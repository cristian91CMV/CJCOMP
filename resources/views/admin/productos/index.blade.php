@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')
    @php $esTecnico = auth()->user()->hasRole('tecnico'); @endphp

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title">NUESTROS <span class="text-cyan">PRODUCTOS</span></h1>
                    <p class="lead opacity-75 mt-4 text-white">
                        {{ $esTecnico ? 'Consulta de productos y disponibilidad en modo lectura.' : 'Gestión de inventario y componentes con actualización en tiempo real.' }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <section class="container mt-n5 pb-5">
        <div class="row">
            <div class="col-12" data-aos="fade-up">

                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                        <i class="bi bi-check-circle-fill mr-2"></i>{{ session('success') }}
                        <button type="button" class="close" data-dismiss="alert">
                            <span>&times;</span>
                        </button>
                    </div>
                @endif

                <div class="card shadow-lg border-0" style="border-radius: 20px; overflow: hidden;">
                    <div class="card-header bg-white py-4">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <h4 class="mb-0 font-weight-bold text-dark">
                                <i class="bi bi-box-seam text-info mr-2"></i>
                                {{ $esTecnico ? 'Consulta de Productos' : 'Gestión de Productos' }}
                            </h4>
                            @unless ($esTecnico)
                                <span class="d-none d-md-inline mx-3">—</span>
                                <a href="{{ route('admin.productos.create') }}"
                                    class="btn btn-dark rounded-pill px-4 shadow-sm font-weight-bold">
                                    <i class="bi bi-plus-circle-fill mr-2 text-cyan"></i> AGREGAR PRODUCTO
                                </a>
                            @endunless
                        </div>
                    </div>

                    <div class="card-body p-0">
                        <div class="p-4">
                            <livewire:admin.product-table />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Modal para ver imagen grande -->
    <div class="modal fade" id="modalImagenGrande" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content" style="background: transparent; border: none;">
                <div class="modal-body text-center p-0">
                    <button type="button" class="close position-absolute" data-dismiss="modal"
                        style="top: 10px; right: 25px; color: white; opacity: 1; z-index: 10; font-size: 2rem;">
                        <span>&times;</span>
                    </button>
                    <img id="imagenGrande" src="" alt="" class="img-fluid rounded shadow-lg"
                        style="max-height: 80vh;">
                </div>
            </div>
        </div>
    </div>
    <!-- Formulario oculto para eliminar -->
    @unless ($esTecnico)
        <form id="formEliminar" method="POST" style="display: none;">
            @csrf
            @method('DELETE')
        </form>
    @endunless
@endsection
