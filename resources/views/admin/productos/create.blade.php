@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title">CREAR <span class="text-cyan">PRODUCTO</span></h1>
                    <p class="lead opacity-75 mt-4 text-white">Agrega un nuevo producto al inventario</p>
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
                                <i class="bi bi-plus-circle-fill text-info mr-2"></i>
                                Nuevo Producto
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

                        <form id="formProducto" action="{{ route('admin.productos.store') }}" method="POST"
                            enctype="multipart/form-data">
                            @csrf

                            <div class="row">
                                <!-- Columna Izquierda -->
                                <div class="col-12 col-md-8">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-box text-info mr-1"></i>Nombre del Producto
                                            <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" name="nombre" class="form-control form-control-lg"
                                            placeholder="Ej: Procesador Intel Core i7" value="{{ old('nombre') }}" required>
                                    </div>

                                    <div class="row">
                                        <div class="col-12 col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-upc text-info mr-1"></i>SKU
                                                    <span class="text-danger">*</span>
                                                </label>
                                                <input type="text" name="sku" class="form-control"
                                                    placeholder="Ej: LAP-001" value="{{ old('sku') }}" required>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-tag text-info mr-1"></i>Categoría ABC
                                                </label>
                                                <select name="categoria_abc" class="form-control">
                                                    <option value=""
                                                        {{ old('categoria_abc') == '' ? 'selected' : '' }}>Seleccionar...
                                                    </option>
                                                    <option value="A"
                                                        {{ old('categoria_abc') == 'A' ? 'selected' : '' }}>A (Alta
                                                        Rotación)</option>
                                                    <option value="B"
                                                        {{ old('categoria_abc') == 'B' ? 'selected' : '' }}>B (Media
                                                        Rotación)</option>
                                                    <option value="C"
                                                        {{ old('categoria_abc') == 'C' ? 'selected' : '' }}>C (Baja
                                                        Rotación)</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-12 col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-gear text-info mr-1"></i>Modelo
                                                    <span class="text-danger">*</span>
                                                </label>
                                                <input type="text" name="modelo" class="form-control"
                                                    placeholder="Ej: i7-13700K" value="{{ old('modelo') }}" required>
                                            </div>
                                        </div>

                                        <div class="col-12 col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-building text-info mr-1"></i>Marca
                                                </label>
                                                <input type="text" name="marca" class="form-control"
                                                    placeholder="Ej: Intel" value="{{ old('marca') }}">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-textarea-t text-info mr-1"></i>Descripción
                                        </label>
                                        <textarea name="descripcion" class="form-control" rows="4"
                                            placeholder="Describe las características principales del producto...">{{ old('descripcion') }}</textarea>
                                        <small class="form-text text-muted">Máximo 1000 caracteres</small>
                                    </div>

                                    <div class="row">
                                        <div class="col-12 col-md-6">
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
                                                        value="{{ old('precio') }}" required>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-12 col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-box-seam text-warning mr-1"></i>Stock Físico Inicial
                                                    <span class="text-danger">*</span>
                                                </label>
                                                <input type="number" name="stock_fisico" class="form-control"
                                                    placeholder="0" min="0" value="{{ old('stock_fisico') }}"
                                                    required>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-12 col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-shield-lock text-danger mr-1"></i>Stock de Seguridad
                                                </label>
                                                <input type="number" name="stock_seguridad" class="form-control"
                                                    placeholder="0" min="0"
                                                    value="{{ old('stock_seguridad', 0) }}">
                                            </div>
                                        </div>

                                        <div class="col-12 col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">
                                                    <i class="bi bi-reception-2 text-primary mr-1"></i>Punto de Reorden
                                                </label>
                                                <input type="number" name="punto_reorden" class="form-control"
                                                    placeholder="0" min="0"
                                                    value="{{ old('punto_reorden', 0) }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Columna Derecha - Imagen -->
                                <div class="col-12 col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-image text-info mr-1"></i>Imágenes del Producto
                                        </label>
                                        <div class="custom-file mb-3">
                                            <input type="file" name="imagenes[]" multiple id="imagen-producto"
                                                class="custom-file-input" accept="image/jpeg,image/png,image/jpg">
                                            <label class="custom-file-label" for="imagen-producto">Seleccionar
                                                archivo...</label>
                                        </div>
                                        <small class="form-text text-muted d-block mb-3">
                                            Formatos: JPG, JPEG, PNG. Máx 2MB
                                        </small>

                                        <!-- Preview de la imagen -->
                                        <div class="text-center">
                                            <img id="preview-imagen-producto"
                                                src="{{ asset('assets/img/misc/placeholder.svg') }}"
                                                class="img-fluid rounded shadow"
                                                style="max-height: 250px; object-fit: contain; border: 2px dashed #ddd; padding: 10px;">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4">

                            <div class="text-right">
                                <a href="{{ route('admin.productos.index') }}"
                                    class="btn btn-outline-secondary rounded-pill px-4 mr-2">
                                    <i class="bi bi-x-circle mr-2"></i>CANCELAR
                                </a>
                                <button type="submit"
                                    class="btn btn-info text-white rounded-pill px-5 shadow-sm font-weight-bold">
                                    <i class="bi bi-save mr-2"></i>GUARDAR PRODUCTO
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
        // Actualizar texto del custom-file-input
        document.querySelector('.custom-file-input').addEventListener('change', function(e) {
            const fileName = e.target.files[0]?.name || 'Seleccionar archivo...';
            const label = e.target.nextElementSibling;
            label.textContent = fileName;
        });
    </script>
@endsection
