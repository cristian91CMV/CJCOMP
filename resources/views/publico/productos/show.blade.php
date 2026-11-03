@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom py-5">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container py-4">
            <div class="row align-items-center">

                <div class="col-lg-8" data-aos="fade-right">
                    <h1 class="hero-title text-shadow">{{ strtoupper($producto->nombre) }}</h1>
                    <div class="d-flex align-items-center mt-3 gap-3">
                        <span class="badge badge-outline-cyan px-3 py-2 rounded-pill">{{ $producto->marca }}</span>
                        <span class="text-white opacity-75">/</span>
                        <span class="text-white opacity-75 font-weight-light">{{ $producto->modelo }}</span>
                    </div>
                </div>
                <div class="col-lg-4" data-aos="fade-left">
                    <a href="{{ route('public.productos') }}" class="btn btn-outline-light w-100 gap-2"><i
                            class="bi bi-arrow-left"></i> Regresar al Catálogo</a>
                </div>
            </div>
        </div>
    </div>

    <section class="container mt-n5 pb-5">
        <div class="card shadow-2xl border-0 overflow-hidden"
            style="border-radius: 30px; background: rgba(15, 23, 42, 0.9); backdrop-filter: blur(20px);">
            <div class="card-body p-0">
                <div class="row no-gutters">
                    <!-- Galería de Imagen -->
                    <div class="col-md-6 bg-white d-flex align-items-center justify-content-center p-4 p-md-5"
                        style="min-height: 450px;">
                        <div class="product-gallery w-100">
                            <div class="main-image-container position-relative mb-3">
                                @if ($producto->imagen)
                                    <img src="{{ asset('storage/' . $producto->imagen) }}" alt="{{ $producto->nombre }}"
                                        class="img-fluid main-product-image transition-all hover-zoom" id="mainImage"
                                        style="max-height: 400px; width: 100%; object-fit: contain;">
                                @else
                                    <div
                                        class="p-5 bg-light rounded-xl text-muted text-center h-100 d-flex flex-column justify-content-center">
                                        <i class="bi bi-image text-secondary h1 mb-2"></i>
                                        Sin imagen disponible
                                    </div>
                                @endif

                                <!-- Badge de Estado (Nuevo/Usado) -->
                                <div class="position-absolute" style="top: 0; left: 0;">
                                    <span
                                        class="badge {{ $producto->estado_condicion == 'nuevo' ? 'bg-info' : 'bg-secondary' }} text-white px-3 py-2 rounded-lg shadow-sm">
                                        {{ strtoupper($producto->estado_condicion ?? 'NUEVO') }}
                                    </span>
                                </div>
                            </div>

                            <!-- Miniaturas (Simuladas si solo hay una) -->
                            <div class="d-flex gap-2 justify-content-center mt-4">
                                @foreach ($producto->imagenes as $imagen)
                                    <button type="button" class="thumb-item border rounded-lg p-1 {{ $loop->first ? 'active' : '' }}"
                                        data-src="{{ asset('storage/' . $imagen->ruta) }}" onclick="changeImage(this, this.dataset.src)">
                                        <img src="{{ asset('storage/' . $imagen->ruta) }}" class="img-fluid rounded"
                                            alt="{{ $producto->nombre }} - imagen {{ $loop->iteration }}"
                                            style="width: 60px; height: 60px; object-fit: cover;">
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Información Detalles -->
                    <div class="col-md-6 p-4 p-md-5 d-flex flex-column">
                        <div class="mb-auto">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <span class="text-cyan small font-weight-bold text-uppercase tracking-wider">SKU:
                                        {{ $producto->sku }}</span>
                                    <h2 class="font-weight-bold text-white mt-1">{{ $producto->nombre }}</h2>
                                </div>
                                <div class="text-right">
                                    @if ($producto->stock_disponible > $producto->stock_seguridad)
                                        <span class="badge badge-success px-3 py-2 rounded-pill shadow-sm">
                                            <i class="bi bi-check2-circle mr-1"></i> DISPONIBLE
                                        </span>
                                    @elseif($producto->stock_disponible > 0)
                                        <span class="badge badge-warning px-3 py-2 rounded-pill shadow-sm">
                                            <i class="bi bi-exclamation-triangle mr-1"></i> STOCK BAJO
                                        </span>
                                    @else
                                        <span class="badge badge-danger px-3 py-2 rounded-pill shadow-sm">
                                            <i class="bi bi-x-circle mr-1"></i> AGOTADO
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="price-box mb-4 p-3 rounded-xl bg-slate-800 border border-slate-700">
                                <span class="text-muted small d-block">Precio actual</span>
                                <h1 class="text-cyan font-weight-bold mb-0">
                                    {{ number_format($producto->precio, 2) }} <small class="h4">Bs.</small>
                                </h1>
                            </div>

                            <p class="text-white opacity-75 mb-4" style="line-height: 1.7; font-size: 1.05rem;">
                                {{ $producto->descripcion ?: 'Este producto tecnológico de alta gama ofrece el rendimiento y la confiabilidad que necesitas para tus tareas diarias o profesionales.' }}
                            </p>

                            <div class="technical-specs mb-5">
                                <div class="row">
                                    <div class="col-6 mb-3">
                                        <div class="d-flex align-items-center">
                                            <div class="icon-circle bg-slate-800 text-cyan mr-3">
                                                <i class="bi bi-cpu"></i>
                                            </div>
                                            <div>
                                                <span class="text-muted small d-block">Marca</span>
                                                <span class="text-white">{{ $producto->marca }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="d-flex align-items-center">
                                            <div class="icon-circle bg-slate-800 text-cyan mr-3">
                                                <i class="bi bi-box-seam"></i>
                                            </div>
                                            <div>
                                                <span class="text-muted small d-block">Stock Disponible</span>
                                                <span class="text-white">{{ $producto->stock_disponible }} unidades</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="action-buttons">
                            @if ($producto->stock_disponible > 0)
                                <div class="row justify-content-center">
                                    <div class="col-12 col-md-8">
                                        <button id="btnReservar"
                                            class="btn btn-outline-success btn-lg w-100 rounded-pill py-3 px-4 font-weight-bold transition-all hover-bg-success shadow-lg hover-scale">
                                            <i class="bi bi-whatsapp mr-2"></i> RESERVAR POR WHATSAPP
                                        </button>
                                    </div>
                                </div>
                            @else
                                <button class="btn btn-secondary btn-lg w-100 rounded-pill py-3 opacity-50" disabled>
                                    <i class="bi bi-slash-circle mr-2"></i> PRODUCTO AGOTADO
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Estilos Adicionales Inline para esta página -->
        <style>
            .hover-zoom:hover {
                transform: scale(1.05);
            }

            .transition-all {
                transition: all 0.3s ease;
            }

            .cursor-pointer {
                cursor: pointer;
            }

            .rounded-xl {
                border-radius: 1rem;
            }

            .bg-slate-800 {
                background: #1e293b;
            }

            .border-slate-700 {
                border-color: #334155;
            }

            .icon-circle {
                width: 45px;
                height: 45px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 1.2rem;
            }

            .hover-scale:hover {
                transform: translateY(-3px);
            }

            .hover-bg-success:hover {
                background-color: #28a745 !important;
                color: white !important;
            }

            .text-shadow {
                text-shadow: 0 4px 6px rgba(0, 0, 0, 0.3);
            }

            .tracking-wider {
                letter-spacing: 0.05em;
            }

            .thumb-item.active {
                border-color: #06b6d4 !important;
                outline: 2px solid #06b6d4;
            }
        </style>

        <script>
            function changeImage(el, src) {
                document.getElementById('mainImage').src = src;
                document.querySelectorAll('.thumb-item').forEach(t => t.classList.remove('active'));
                el.classList.add('active');
            }
        </script>
    </section>

    @auth
        <script>
            document.getElementById('btnReservar')?.addEventListener('click', function() {
                const btn = this;
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm mr-2"></span> Reservando...';

                fetch("{{ route('productos.reservar', $producto->id) }}", {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            window.open(data.redirect_url, '_blank');
                            location.reload(); // Recargar para actualizar stock en UI
                        } else {
                            alert('Error: ' + data.message);
                            btn.disabled = false;
                            btn.innerHTML = '<i class="bi bi-whatsapp me-2"></i> Reservar por WhatsApp';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Ocurrió un error al procesar la reserva.');
                        btn.disabled = false;
                        btn.innerHTML = '<i class="bi bi-whatsapp me-2"></i> Reservar por WhatsApp';
                    });
            });
        </script>
    @else
        <script>
            document.getElementById('btnReservar')?.addEventListener('click', () => {
                window.location.href = "{{ route('login') }}";
            });
        </script>
    @endauth
@endsection
