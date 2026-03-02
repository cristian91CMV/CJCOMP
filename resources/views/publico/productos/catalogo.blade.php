@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')
    <div class="container-fluid px-3 px-md-4 py-4 py-md-5">
        <div class="text-center mb-4 mb-md-5" data-aos="fade-down">
            <h1 class="hero-title text-white font-weight-bold">Nuestro <span class="text-cyan">Catálogo</span></h1>
            <p class="text-muted">Encuentra los mejores productos para tus necesidades</p>
        </div>

        <div class="row">
            @forelse($productos as $producto)
                <div class="col-12 col-sm-6 col-lg-4 mb-3 mb-md-4" data-aos="zoom-in">
                    <div class="card h-100 feature-card border-0 shadow-lg">
                        <div class="p-3 text-center">
                            <img src="{{ $producto->imagen ? asset('storage/' . $producto->imagen) : asset('assets/img/misc/placeholder.svg') }}"
                                class="img-fluid rounded-lg" style="max-height: 200px; object-fit: contain;"
                                alt="{{ $producto->nombre }}">
                        </div>

                        <div class="card-body d-flex flex-column px-3 px-md-4">
                            <h5 class="card-title text-white font-weight-bold">{{ $producto->nombre }}</h5>
                            <p class="card-text text-muted small flex-grow-1">
                                {{ Str::limit($producto->descripcion, 100) }}
                            </p>
                            <div
                                class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2">
                                <span class="h4 text-cyan font-weight-bold mb-0">BS {{ number_format($producto->precio, 2) }}
                                </span>
                            </div>
                            <a href="{{ route('public.productos.show', $producto->id) }}" class="btn btn-outline-info btn-sm rounded-pill mt-3 px-3 w-100 w-sm-auto ">Ver
                                detalles
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-white opacity-50">
                    <i class="bi bi-box-seam h1 d-block mb-3"></i>
                    <p>No hay productos disponibles en este momento.</p>
                </div>
            @endforelse
        </div>
    </div>
@endsection
