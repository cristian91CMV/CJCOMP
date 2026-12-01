@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')
    @php
        $stockInicial = (int) old('stock', 0);
        $serialesIniciales = old('seriales', []);
        $serialesIniciales = is_array($serialesIniciales)
            ? array_values($serialesIniciales)
            : (preg_split('/\R/u', (string) $serialesIniciales) ?: []);
    @endphp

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

                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-building text-info mr-1"></i>Marca
                                        </label>
                                        <input type="text" name="marca" class="form-control"
                                            placeholder="Ej: Intel" value="{{ old('marca') }}">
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
                                                    <i class="bi bi-box-seam text-warning mr-1"></i>Stock Inicial
                                                    <span class="text-danger">*</span>
                                                </label>
                                                <input type="number" name="stock" class="form-control"
                                                    id="stock-inicial"
                                                    placeholder="0" min="0" value="{{ old('stock', 0) }}"
                                                    required>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-upc-scan text-info mr-1"></i>Números de serie
                                        </label>
                                        <div id="seriales-iniciales" class="row">
                                            @for ($indice = 0; $indice < $stockInicial; $indice++)
                                                <div class="col-md-6 form-group">
                                                    <label for="serial-inicial-{{ $indice }}">Serie {{ $indice + 1 }}</label>
                                                    <input id="serial-inicial-{{ $indice }}" type="text" name="seriales[]"
                                                        class="form-control" value="{{ $serialesIniciales[$indice] ?? '' }}"
                                                        maxlength="255" required>
                                                </div>
                                            @endfor
                                        </div>
                                        <small class="form-text text-muted">
                                            Se genera un campo por cada unidad del stock inicial.
                                        </small>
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

                                        <div id="preview-imagenes-producto" class="row"></div>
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
        const stockInicial = document.getElementById('stock-inicial');
        const camposSeriales = document.getElementById('seriales-iniciales');
        const seriesIniciales = @json($serialesIniciales);

        function actualizarCamposSeriales() {
            const cantidad = Math.max(0, Number(stockInicial.value) || 0);
            const actuales = Array.from(camposSeriales.querySelectorAll('input')).map(input => input.value);
            camposSeriales.replaceChildren();

            for (let indice = 0; indice < cantidad; indice++) {
                const columna = document.createElement('div');
                columna.className = 'col-md-6 form-group';
                const etiqueta = document.createElement('label');
                etiqueta.htmlFor = `serial-inicial-${indice}`;
                etiqueta.textContent = `Serie ${indice + 1}`;
                const campo = document.createElement('input');
                campo.id = `serial-inicial-${indice}`;
                campo.name = 'seriales[]';
                campo.type = 'text';
                campo.maxLength = 255;
                campo.required = true;
                campo.className = 'form-control';
                campo.value = actuales[indice] ?? seriesIniciales[indice] ?? '';
                columna.append(etiqueta, campo);
                camposSeriales.append(columna);
            }
        }

        stockInicial.addEventListener('input', actualizarCamposSeriales);

        document.getElementById('imagen-producto').addEventListener('change', function() {
            const label = this.nextElementSibling;
            const files = Array.from(this.files);
            label.textContent = files.length ? `${files.length} imágenes seleccionadas` : 'Seleccionar archivo...';
            const previews = document.getElementById('preview-imagenes-producto');
            previews.replaceChildren();

            files.forEach(file => {
                const column = document.createElement('div');
                column.className = 'col-6 mb-2';
                const image = document.createElement('img');
                image.src = URL.createObjectURL(file);
                image.alt = file.name;
                image.className = 'img-fluid rounded shadow';
                image.style.maxHeight = '120px';
                image.style.objectFit = 'contain';
                column.append(image);
                previews.append(column);
            });
        });
    </script>
@endsection
