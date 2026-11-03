@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title">EDITAR <span class="text-cyan">PRODUCTO</span></h1>
                    <p class="lead opacity-75 mt-4 text-white">Modifica la información del producto</p>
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
                                <i class="bi bi-pencil-square text-warning mr-2"></i>
                                Editar Producto
                            </h4>
                            <a href="{{ route('admin.productos.index') }}" class="btn btn-outline-secondary rounded-pill">
                                <i class="bi bi-arrow-left mr-2"></i>Volver
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-5">
                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="bi bi-check-circle-fill mr-2"></i>{{ session('success') }}
                                <button type="button" class="close" data-dismiss="alert">
                                    <span>&times;</span>
                                </button>
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bi bi-exclamation-triangle-fill mr-2"></i>
                                <strong>Errores encontrados:</strong>
                                <ul class="mb-0 mt-2">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                                <button type="button" class="close" data-dismiss="alert">
                                    <span>&times;</span>
                                </button>
                            </div>
                        @endif

                        <form id="formEditarProducto" action="{{ route('admin.productos.update', $producto->id) }}"
                            method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            <div class="row">
                                <!-- Columna Izquierda -->
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-box text-info mr-1"></i>Nombre del Producto
                                            <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" name="nombre" class="form-control form-control-lg"
                                            placeholder="Ej: Procesador Intel Core i7"
                                            value="{{ old('nombre', $producto->nombre) }}" required>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-upc text-info mr-1"></i>SKU
                                                    <span class="text-danger">*</span>
                                                </label>
                                                <input type="text" name="sku" class="form-control"
                                                    placeholder="Ej: LAP-001" value="{{ old('sku', $producto->sku) }}"
                                                    required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-tag text-info mr-1"></i>Categoría ABC
                                                </label>
                                                <select name="categoria_abc" class="form-control">
                                                    <option value=""
                                                        {{ old('categoria_abc', $producto->categoria_abc) == '' ? 'selected' : '' }}>
                                                        Seleccionar...</option>
                                                    <option value="A"
                                                        {{ old('categoria_abc', $producto->categoria_abc) == 'A' ? 'selected' : '' }}>
                                                        A (Alta Rotación)</option>
                                                    <option value="B"
                                                        {{ old('categoria_abc', $producto->categoria_abc) == 'B' ? 'selected' : '' }}>
                                                        B (Media Rotación)</option>
                                                    <option value="C"
                                                        {{ old('categoria_abc', $producto->categoria_abc) == 'C' ? 'selected' : '' }}>
                                                        C (Baja Rotación)</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-gear text-info mr-1"></i>Modelo
                                                    <span class="text-danger">*</span>
                                                </label>
                                                <input type="text" name="modelo" class="form-control"
                                                    placeholder="Ej: i7-13700K"
                                                    value="{{ old('modelo', $producto->modelo) }}" required>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-building text-info mr-1"></i>Marca
                                                </label>
                                                <input type="text" name="marca" class="form-control"
                                                    placeholder="Ej: Intel" value="{{ old('marca', $producto->marca) }}">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-textarea-t text-info mr-1"></i>Descripción
                                        </label>
                                        <textarea name="descripcion" class="form-control" rows="4"
                                            placeholder="Describe las características principales del producto...">{{ old('descripcion', $producto->descripcion) }}</textarea>
                                        <small class="form-text text-muted">Máximo 1000 caracteres</small>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-currency-dollar text-success mr-1"></i>Precio de Venta
                                                    <span class="text-danger">*</span>
                                                </label>
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text">$</span>
                                                    </div>
                                                    <input type="number" name="precio" class="form-control"
                                                        placeholder="0.00" step="0.01" min="0"
                                                        value="{{ old('precio', $producto->precio) }}" required>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-box-seam text-warning mr-1"></i>Stock Físico
                                                    <span class="text-danger">*</span>
                                                </label>
                                                <input type="number" name="stock_fisico" class="form-control"
                                                    placeholder="0" min="0"
                                                    value="{{ old('stock_fisico', $producto->stock_fisico) }}" required>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-shield-lock text-danger mr-1"></i>Stock de Seguridad
                                                </label>
                                                <input type="number" name="stock_seguridad" class="form-control"
                                                    placeholder="0" min="0"
                                                    value="{{ old('stock_seguridad', $producto->stock_seguridad) }}">
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-reception-2 text-primary mr-1"></i>Punto de Reorden
                                                </label>
                                                <input type="number" name="punto_reorden" class="form-control"
                                                    placeholder="0" min="0"
                                                    value="{{ old('punto_reorden', $producto->punto_reorden) }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Columna Derecha - Imagen -->
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-image text-info mr-1"></i>Imágenes del Producto
                                        </label>

                                        <!-- Imagen actual -->
                                        <div class="text-center mb-3 p-3 rounded" style="background: #f4f7f6;">
                                            <p class="small text-muted mb-2">Imagen Actual:</p>
                                            @if ($producto->imagen)
                                                <img id="preview-editar-imagen-producto"
                                                    src="{{ asset('storage/' . $producto->imagen) }}"
                                                    class="img-fluid rounded shadow"
                                                    style="max-height: 200px; object-fit: contain;">
                                            @else
                                                <img id="preview-editar-imagen-producto"
                                                    src="{{ asset('assets/img/misc/placeholder.svg') }}"
                                                    class="img-fluid rounded shadow"
                                                    style="max-height: 200px; object-fit: contain;">
                                            @endif
                                        </div>

                                        <!-- Input para nueva imagen -->
                                        <div class="custom-file mb-3">
                                            <input type="file" name="imagenes[]" multiple id="editar-imagen-producto"
                                                class="custom-file-input" accept="image/jpeg,image/png,image/jpg">
                                            <label class="custom-file-label" for="editar-imagen-producto">Agregar
                                                imágenes...</label>
                                            <small class="form-text text-muted d-block">
                                                <i class="bi bi-info-circle mr-1"></i>
                                                Formatos: JPG, JPEG, PNG. Máx. 2MB por imagen, hasta 10 por envío. Las nuevas imágenes se añaden a la galería.
                                            </small>
                                        </div>
                                    </div>
                                </div>

                                <hr class="my-4">

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="text-muted small">
                                            <i class="bi bi-info-circle mr-1"></i>
                                            <strong>Registro creado:</strong>
                                            {{ $producto->created_at->format('d/m/Y H:i') }}
                                        </div>
                                    </div>
                                    <div class="col-md-6 text-md-right">
                                        <div class="text-muted small">
                                            <i class="bi bi-clock-history mr-1"></i>
                                            <strong>Última modificación:</strong>
                                            {{ $producto->updated_at->format('d/m/Y H:i') }}
                                        </div>
                                    </div>
                                </div>

                                <hr class="my-4">

                                <div class="text-right">
                                    <a href="{{ route('admin.productos.index') }}"
                                        class="btn btn-outline-secondary rounded-pill px-4 mr-2">
                                        <i class="bi bi-x-circle mr-2"></i>Cancelar
                                    </a>
                                    <button type="submit"
                                        class="btn btn-warning text-dark rounded-pill px-5 shadow-sm font-weight-bold">
                                        <i class="bi bi-save mr-2"></i>ACTUALIZAR PRODUCTO
                                    </button>
                                </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('js')
    <script src="{{ asset('assets/js/producto/productos.js') }}"></script>
    <script>
        document.querySelector('.custom-file-input').addEventListener('change', function(e) {
            const fileName = e.target.files[0]?.name || 'Cambiar imagen...';
            const label = e.target.nextElementSibling;
            label.textContent = fileName;
        });
    </script>
@endsection
