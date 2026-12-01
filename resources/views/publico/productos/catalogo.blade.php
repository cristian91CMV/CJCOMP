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
                            @if ($producto->imagenes->isNotEmpty())
                                <div id="producto-imagenes-{{ $producto->id }}" class="carousel slide"
                                    data-ride="carousel">
                                    <div class="carousel-inner">
                                        @foreach ($producto->imagenes as $imagen)
                                            <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                                                <img src="{{ asset('storage/' . $imagen->ruta) }}"
                                                    class="img-fluid rounded-lg"
                                                    style="height: 200px; width: 100%; object-fit: contain;"
                                                    alt="{{ $producto->nombre }} - imagen {{ $loop->iteration }}"
                                                    loading="lazy" decoding="async">
                                            </div>
                                        @endforeach
                                    </div>
                                    @if ($producto->imagenes->count() > 1)
                                        <a class="carousel-control-prev" href="#producto-imagenes-{{ $producto->id }}"
                                            role="button" data-slide="prev" aria-label="Imagen anterior">
                                            <span class="carousel-control-prev-icon rounded-circle"
                                                style="background-color: rgba(0,0,0,.55)" aria-hidden="true"></span>
                                        </a>
                                        <a class="carousel-control-next" href="#producto-imagenes-{{ $producto->id }}"
                                            role="button" data-slide="next" aria-label="Imagen siguiente">
                                            <span class="carousel-control-next-icon rounded-circle"
                                                style="background-color: rgba(0,0,0,.55)" aria-hidden="true"></span>
                                        </a>
                                    @endif
                                </div>
                            @else
                                <img src="{{ asset('assets/img/misc/placeholder.svg') }}"
                                    class="img-fluid rounded-lg" style="max-height: 200px; object-fit: contain;"
                                    alt="{{ $producto->nombre }}" loading="lazy" decoding="async">
                            @endif
                        </div>

                        <div class="card-body d-flex flex-column px-3 px-md-4">
                            <h5 class="card-title text-white font-weight-bold">{{ $producto->nombre }}</h5>
                            <p class="card-text text-muted small flex-grow-1">{{ $producto->marca ?: 'Sin marca' }}</p>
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

        @if ($productos->hasPages())
            <nav class="d-flex justify-content-center mt-4" aria-label="Páginas del catálogo">
                {{ $productos->links('pagination::bootstrap-4') }}
            </nav>
        @endif
    </div>
@endsection
