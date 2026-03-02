@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title">NUESTROS <span class="text-cyan">PRODUCTOS</span></h1>
                    <p class="lead opacity-75 mt-4 text-white">Gestión de inventario y componentes con actualización en
                        tiempo real.</p>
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
                                Gestión de Productos
                            </h4>
                            <span class="d-none d-md-inline mx-3">—</span>
                            <a href="{{ route('admin.productos.create') }}"
                                class="btn btn-dark rounded-pill px-4 shadow-sm font-weight-bold">
                                <i class="bi bi-plus-circle-fill mr-2 text-cyan"></i> AGREGAR PRODUCTO
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive p-4">
                            <table id="tablaProductos" class="table table-hover mb-0" style="width:100%">
                                <thead class="thead-dark">
                                    <tr>
                                        <th class="px-3">ID</th>
                                        <th>Imagen</th>
                                        <th>SKU</th>
                                        <th>Producto</th>
                                        <th>Modelo</th>
                                        <th>Marca</th>
                                        <th>Precio</th>
                                        <th>Stock Físico</th>
                                        <th>Disponible</th>
                                        <th>ABC</th>
                                        <th class="text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($productos as $producto)
                                        <tr>
                                            <td class="px-3 align-middle text-dark font-weight-bold">{{ $producto->id }}
                                            </td>
                                            <td class="align-middle">
                                                @if ($producto->imagen)
                                                    <img src="{{ asset('storage/' . $producto->imagen) }}"
                                                        alt="{{ $producto->nombre }}"
                                                        style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px; cursor: pointer;"
                                                        onclick="verImagenGrande('{{ asset('storage/' . $producto->imagen) }}', '{{ $producto->nombre }}')">
                                                @else
                                                    <img src="{{ asset('assets/img/misc/placeholder.svg') }}"
                                                        alt="Sin imagen"
                                                        style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px; opacity: 0.5;">
                                                @endif
                                            </td>
                                            <td class="align-middle text-dark">{{ $producto->sku }}</td>
                                            <td class="align-middle">
                                                <strong class="font-weight-bold text-white">{{ $producto->nombre }}</strong>
                                            </td>
                                            <td class="align-middle text-dark">{{ $producto->modelo }}</td>
                                            <td class="align-middle text-dark">{{ $producto->marca ?: 'Sin marca' }}</td>
                                            <td class="align-middle font-weight-bold text-success">
                                                {{ number_format($producto->precio, 2) }} Bs
                                            </td>
                                            <td class="align-middle text-dark">
                                                {{ $producto->stock_fisico }}
                                            </td>
                                            <td class="align-middle">
                                                @if ($producto->stock_disponible > $producto->stock_seguridad)
                                                    <span
                                                        class="badge badge-success badge-pill px-3">{{ $producto->stock_disponible }}</span>
                                                @elseif($producto->stock_disponible > 0)
                                                    <span
                                                        class="badge badge-warning badge-pill px-3">{{ $producto->stock_disponible }}</span>
                                                @else
                                                    <span class="badge badge-danger badge-pill px-3">AGOTADO</span>
                                                @endif
                                            </td>
                                            <td class="align-middle">
                                                @if ($producto->categoria_abc)
                                                    <span class="badge badge-info">{{ $producto->categoria_abc }}</span>
                                                @else
                                                    -
                                                @endif
                                            </td>

                                            <td class="text-center align-middle">
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('admin.productos.show', $producto->id) }}"
                                                        class="btn btn-sm btn-outline-info border-0" title="Ver detalle">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="{{ route('admin.productos.edit', $producto->id) }}"
                                                        class="btn btn-sm btn-outline-warning border-0" title="Editar">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-sm btn-outline-danger border-0"
                                                        onclick="confirmarEliminacion('productos', {{ $producto->id }}, '{{ $producto->nombre }}')"
                                                        title="Eliminar">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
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
    <form id="formEliminar" method="POST" style="display: none;">
        @csrf
        @method('DELETE')
    </form>
@endsection
