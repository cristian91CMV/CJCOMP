@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title">DETALLE DEL <span class="text-cyan">PRODUCTO</span></h1>
                    <p class="lead opacity-75 mt-4 text-white">Información completa del producto</p>
                </div>
            </div>
        </div>
    </div>

    <section class="container mt-n5 pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-10" data-aos="fade-up">
                <div class="card shadow-lg border-0" style="border-radius: 20px;">
                    <div class="card-header bg-white py-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0 font-weight-bold text-dark">
                                <i class="bi bi-eye-fill text-info mr-2"></i>
                                Información del Producto
                            </h4>
                            <a href="{{ route('admin.productos.index') }}" class="btn btn-outline-secondary rounded-pill">
                                <i class="bi bi-arrow-left mr-2"></i>Volver
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-5">
                        <div class="row">
                            <!-- Columna Izquierda - Imagen -->
                            <div class="col-md-5 mb-4 mb-md-0">
                                <div class="text-center">
                                    @if ($producto->imagen)
                                        <img src="{{ asset('storage/' . $producto->imagen) }}" alt="{{ $producto->nombre }}"
                                            class="img-fluid rounded shadow-lg"
                                            style="max-height: 400px; object-fit: contain; border: 3px solid #06b6d4; padding: 20px; background: white;">
                                    @else
                                        <img src="{{ asset('assets/img/misc/placeholder.svg') }}" alt="Sin imagen"
                                            class="img-fluid rounded shadow-lg"
                                            style="max-height: 400px; object-fit: contain; border: 3px solid #ddd; padding: 20px;">
                                    @endif
                                </div>

                                <!-- Info adicional en cards -->
                                <div class="row mt-4">
                                    <div class="col-6 mb-3">
                                        <div class="text-center p-3 rounded" style="background: #f4f7f6;">
                                            <i class="bi bi-box-seam text-info" style="font-size: 1.5rem;"></i>
                                            <p class="mb-0 mt-2 small text-muted">Stock Físico</p>
                                            <h4 class="mb-0 font-weight-bold text-dark">{{ $producto->stock_fisico }}</h4>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="text-center p-3 rounded" style="background: #f4f7f6;">
                                            <i class="bi bi-bookmark-check text-warning" style="font-size: 1.5rem;"></i>
                                            <p class="mb-0 mt-2 small text-muted">Reservado</p>
                                            <h4 class="mb-0 font-weight-bold text-dark">{{ $producto->stock_reservado }}
                                            </h4>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="text-center p-3 rounded" style="background: #f4f7f6;">
                                            <i class="bi bi-check-circle text-success" style="font-size: 1.5rem;"></i>
                                            <p class="mb-0 mt-2 small text-muted">Disponible</p>
                                            <h4 class="mb-0 font-weight-bold text-success">{{ $producto->stock_disponible }}
                                            </h4>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="text-center p-3 rounded" style="background: #f4f7f6;">
                                            <i class="bi bi-shield-alert text-danger" style="font-size: 1.5rem;"></i>
                                            <p class="mb-0 mt-2 small text-muted">Seguridad</p>
                                            <h4 class="mb-0 font-weight-bold text-dark">{{ $producto->stock_seguridad }}
                                            </h4>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="text-center p-3 rounded" style="background: #f4f7f6;">
                                            <i class="bi bi-currency-dollar text-primary" style="font-size: 1.5rem;"></i>
                                            <p class="mb-0 mt-2 small text-muted">Costo PMP</p>
                                            <h4 class="mb-0 font-weight-bold text-primary">
                                                {{ number_format($producto->costo_pmp, 2) }} Bs</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Columna Derecha - Información -->
                            <div class="col-md-7">
                                <div class="row">
                                    <div class="col-sm-4 mb-4">
                                        <label class="text-muted small text-uppercase font-weight-bold">SKU</label>
                                        <p class="h5 text-dark">{{ $producto->sku ?: 'S/N' }}</p>
                                    </div>
                                    <div class="col-sm-4 mb-4">
                                        <label class="text-muted small text-uppercase font-weight-bold">Categoría
                                            ABC</label>
                                        <p class="h5 text-dark">
                                            @if ($producto->categoria_abc)
                                                <span class="badge badge-primary">{{ $producto->categoria_abc }}</span>
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </p>
                                    </div>
                                    <div class="col-sm-4 mb-4 text-sm-right">
                                        <label
                                            class="text-muted small text-uppercase font-weight-bold d-block">Estado</label>
                                        @if ($producto->stock_disponible > $producto->stock_seguridad)
                                            <span class="badge badge-success px-3 py-2 rounded-pill">ÓPTIMO</span>
                                        @elseif($producto->stock_disponible > 0)
                                            <span class="badge badge-warning px-3 py-2 rounded-pill">CRÍTICO</span>
                                        @else
                                            <span class="badge badge-danger px-3 py-2 rounded-pill">AGOTADO</span>
                                        @endif
                                    </div>

                                    <div class="col-12">
                                        <hr>
                                    </div>

                                    <div class="col-12 mb-4">
                                        <label class="text-muted small text-uppercase font-weight-bold">Nombre del
                                            Producto</label>
                                        <p class="h4 font-weight-bold text-info mb-0">{{ $producto->nombre }}</p>
                                    </div>

                                    <div class="col-sm-6 mb-4">
                                        <label class="text-muted small text-uppercase font-weight-bold">Modelo</label>
                                        <p class="h5 text-dark mb-0">{{ $producto->modelo }}</p>
                                    </div>

                                    <div class="col-sm-6 mb-4">
                                        <label class="text-muted small text-uppercase font-weight-bold">Marca</label>
                                        <p class="h5 text-dark mb-0">{{ $producto->marca ?: 'Sin marca' }}</p>
                                    </div>

                                    <div class="col-12 mb-4">
                                        <label class="text-muted small text-uppercase font-weight-bold">Descripción</label>
                                        <p class="text-secondary p-3 rounded mb-0"
                                            style="background: #f4f7f6; line-height: 1.8;">
                                            {{ $producto->descripcion ?: 'Sin descripción disponible.' }}
                                        </p>
                                    </div>

                                    <div class="col-12">
                                        <hr>
                                    </div>

                                    <div class="col-sm-6 mb-3">
                                        <div class="d-flex align-items-center text-muted">
                                            <i class="bi bi-calendar-plus mr-2" style="font-size: 1.5rem;"></i>
                                            <div>
                                                <small class="d-block font-weight-bold">Fecha de Creación</small>
                                                <span>{{ $producto->created_at->format('d/m/Y H:i') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-6 mb-3">
                                        <div class="d-flex align-items-center text-muted">
                                            <i class="bi bi-calendar-check mr-2" style="font-size: 1.5rem;"></i>
                                            <div>
                                                <small class="d-block font-weight-bold">Última Actualización</small>
                                                <span>{{ $producto->updated_at->format('d/m/Y H:i') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer bg-light d-flex justify-content-between align-items-center py-3">
                        <a href="{{ route('admin.productos.index') }}"
                            class="btn btn-outline-secondary rounded-pill px-4">
                            <i class="bi bi-arrow-left mr-2"></i>Volver al listado
                        </a>
                        <div>
                            <a href="{{ route('admin.productos.edit', $producto->id) }}"
                                class="btn btn-warning text-dark rounded-pill px-4 mr-2">
                                <i class="bi bi-pencil-square mr-2"></i>Editar
                            </a>
                            <form action="{{ route('admin.productos.destroy', $producto->id) }}" method="POST"
                                class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger rounded-pill px-4"
                                    onclick="return confirm('¿Eliminar este producto?')">
                                    <i class="bi bi-trash mr-2"></i>Eliminar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
