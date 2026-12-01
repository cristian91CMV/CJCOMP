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
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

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
                                        style="max-height: 400px; width: 100%; object-fit: contain;"
                                        decoding="async" fetchpriority="high">
                                @else
                                    <div
                                        class="p-5 bg-light rounded-xl text-muted text-center h-100 d-flex flex-column justify-content-center">
                                        <i class="bi bi-image text-secondary h1 mb-2"></i>
                                        Sin imagen disponible
                                    </div>
                                @endif

                            </div>

                            <!-- Miniaturas (Simuladas si solo hay una) -->
                            <div class="d-flex gap-2 justify-content-center mt-4">
                                @foreach ($producto->imagenes as $imagen)
                                    <button type="button" class="thumb-item border rounded-lg p-1 {{ $loop->first ? 'active' : '' }}"
                                        data-src="{{ asset('storage/' . $imagen->ruta) }}" onclick="changeImage(this, this.dataset.src)">
                                        <img src="{{ asset('storage/' . $imagen->ruta) }}" class="img-fluid rounded"
                                            alt="{{ $producto->nombre }} - imagen {{ $loop->iteration }}"
                                            style="width: 60px; height: 60px; object-fit: cover;"
                                            loading="lazy" decoding="async">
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
                                    <h2 class="font-weight-bold text-white mt-1">{{ $producto->nombre }}</h2>
                                </div>
                                <div class="text-right">
                                    @if ($producto->stock_disponible > 0)
                                        <span class="badge badge-success px-3 py-2 rounded-pill shadow-sm">
                                            <i class="bi bi-check2-circle mr-1"></i> DISPONIBLE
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
                                <div class="row">
                                    <div class="col-12 col-lg-6 mb-2">
                                        @php
                                            $reserveLoginUrl = route('login', [
                                                'redirect' => route('public.productos.show', ['producto' => $producto, 'intent' => 'reserve'], false),
                                            ]);
                                        @endphp
                                        @auth
                                            @if (auth()->user()->hasRole('cliente'))
                                                <form action="{{ route('productos.reservar', $producto) }}" method="POST" target="_blank">
                                                    @csrf
                                                    <button id="btnReservar" type="submit"
                                                        class="btn btn-outline-success btn-lg w-100 rounded-pill py-3 px-3 font-weight-bold transition-all hover-bg-success shadow-lg hover-scale">
                                                        <i class="bi bi-whatsapp mr-2"></i> SOLICITAR RESERVA POR WHATSAPP
                                                    </button>
                                                </form>
                                                <small class="form-text text-muted mt-2">
                                                    Env&iacute;a el mensaje con el c&oacute;digo en WhatsApp. Si cierras el chat, no se aparta stock.
                                                    Revisa o cancela la solicitud en <a href="{{ route('cliente.reservas.index') }}">Mis reservas</a>.
                                                </small>
                                            @else
                                                <a href="{{ $reserveLoginUrl }}" class="btn btn-outline-success btn-lg w-100 rounded-pill py-3 px-3 font-weight-bold">
                                                    <i class="bi bi-whatsapp mr-2"></i> SOLICITAR RESERVA POR WHATSAPP
                                                </a>
                                            @endif
                                        @else
                                            <a href="{{ $reserveLoginUrl }}" class="btn btn-outline-success btn-lg w-100 rounded-pill py-3 px-3 font-weight-bold">
                                                <i class="bi bi-whatsapp mr-2"></i> SOLICITAR RESERVA POR WHATSAPP
                                            </a>
                                        @endauth
                                    </div>
                                    <div class="col-12 col-lg-6 mb-2">
                                        @auth
                                            @if (auth()->user()->hasRole('cliente'))
                                                <button type="button" class="btn btn-info btn-lg text-white w-100 rounded-pill py-3 px-3 font-weight-bold"
                                                    data-toggle="modal" data-target="#modalCompra">
                                                    <i class="bi bi-credit-card mr-2"></i> COMPRAR CON YAPE
                                                </button>
                                            @else
                                                <a href="{{ route('login', ['redirect' => route('public.productos.show', ['producto' => $producto, 'intent' => 'buy'], false)]) }}" class="btn btn-info btn-lg text-white w-100 rounded-pill py-3 px-3 font-weight-bold">
                                                    <i class="bi bi-credit-card mr-2"></i> COMPRAR CON YAPE
                                                </a>
                                            @endif
                                        @else
                                            <a href="{{ route('login', ['redirect' => route('public.productos.show', ['producto' => $producto, 'intent' => 'buy'], false)]) }}" class="btn btn-info btn-lg text-white w-100 rounded-pill py-3 px-3 font-weight-bold">
                                                <i class="bi bi-credit-card mr-2"></i> COMPRAR CON YAPE
                                            </a>
                                        @endauth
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

        <div class="modal fade" id="modalCompra" tabindex="-1" role="dialog" aria-labelledby="modalCompraTitulo"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title font-weight-bold" id="modalCompraTitulo">Comprar con Yape</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        @if (is_file(public_path(config('company.yape_qr_image'))))
                            <div class="text-center mb-3">
                                <img src="{{ asset(config('company.yape_qr_image')) }}" alt="Código QR de Yape de CJ COMP"
                                    loading="lazy" decoding="async"
                                    class="img-fluid rounded border p-2" style="max-height: 280px;">
                            </div>
                            <p class="text-dark">Paga <strong>{{ number_format($producto->precio, 2) }} Bs</strong> y sube el comprobante para que el administrador confirme tu compra.</p>
                            @php
                                $perfilCliente = auth()->user()?->cliente;
                                $nombreFiscal = $perfilCliente
                                    ? trim(implode(' ', array_filter([
                                        $perfilCliente->nombre,
                                        $perfilCliente->apellido_paterno,
                                        $perfilCliente->apellido_materno,
                                    ])))
                                    : '';
                            @endphp
                            <form action="{{ route('cliente.productos.comprar', $producto) }}" method="POST"
                                enctype="multipart/form-data" id="formCompraProducto"
                                data-swal-confirm="Se enviará tu comprobante al administrador para revisar el pago."
                                data-swal-title="¿Enviar compra para aprobación?">
                                @csrf
                                <div class="form-group">
                                    <label for="razon-social">Nombre o razón social</label>
                                    <input id="razon-social" type="text" name="razon_social" class="form-control"
                                        maxlength="255" value="{{ old('razon_social', $perfilCliente?->datosFiscales?->razon_social ?? $nombreFiscal) }}" required>
                                </div>
                                <div class="form-group">
                                    <label for="nit-factura">NIT</label>
                                    <input id="nit-factura" type="text" name="nit" class="form-control"
                                        maxlength="30" value="{{ old('nit', $perfilCliente?->datosFiscales?->nit) }}"
                                        placeholder="Escribe 0 si corresponde a consumidor final" required>
                                </div>
                                <div class="form-group">
                                    <label for="metodo-pago">Método de pago</label>
                                    <input id="metodo-pago" type="text" class="form-control" value="Yape" readonly>
                                </div>
                                <input type="hidden" name="metodo_pago" value="Yape">
                                <div class="form-group">
                                    <label for="comprobante-pago">Comprobante de pago</label>
                                    <input id="comprobante-pago" type="file" name="comprobante" class="form-control-file"
                                        accept="image/jpeg,image/png,application/pdf" required>
                                    <small class="form-text text-muted">JPG, PNG o PDF. Máximo 5 MB.</small>
                                </div>
                                <button type="submit" class="btn btn-info text-white btn-block rounded-pill">
                                    Enviar comprobante
                                </button>
                            </form>
                        @else
                            <div class="alert alert-warning mb-0">
                                El código QR de Yape todavía no está configurado. Por favor, intenta más tarde.
                            </div>
                        @endif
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
            document.getElementById('formCompraProducto')?.addEventListener('submit', function(event) {
                const form = this;
                if (form.dataset.confirmed === 'true') return;
                event.preventDefault();
                Swal.fire({
                    icon: 'question',
                    title: form.dataset.swalTitle,
                    text: form.dataset.swalConfirm,
                    showCancelButton: true,
                    confirmButtonText: 'Enviar comprobante',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#06b6d4',
                    cancelButtonColor: '#64748b'
                }).then(function(result) {
                    if (result.isConfirmed) {
                        form.dataset.confirmed = 'true';
                        form.submit();
                    }
                });
            });

            @if (auth()->user()->hasRole('cliente'))
                const intent = new URLSearchParams(window.location.search).get('intent');
                if (intent === 'buy' && window.jQuery) {
                    window.jQuery('#modalCompra').modal('show');
                }
            @endif

            @if ($errors->any())
                Swal.fire({
                    icon: 'error',
                    title: 'Revisa los datos',
                    text: @json($errors->first()),
                    confirmButtonColor: '#06b6d4'
                });
            @endif
        </script>
    @endauth
@endsection
