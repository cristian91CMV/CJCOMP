@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')
    @php
        $serialesExistentes = old('seriales_existentes', []);
        $serialesExistentes = is_array($serialesExistentes) ? $serialesExistentes : [];
        $serialesNuevos = old('seriales', []);
        $serialesNuevos = is_array($serialesNuevos)
            ? array_values($serialesNuevos)
            : (preg_split('/\R/u', (string) $serialesNuevos) ?: []);
    @endphp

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

                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-building text-info mr-1"></i>Marca
                                        </label>
                                        <input type="text" name="marca" class="form-control"
                                            placeholder="Ej: Intel" value="{{ old('marca', $producto->marca) }}">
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
                                                    <i class="bi bi-box-seam text-warning mr-1"></i>Stock
                                                </label>
                                                <input type="number" class="form-control"
                                                    value="{{ $producto->stock }}" readonly>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group mt-3">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-upc-scan text-info mr-1"></i>Números de serie disponibles
                                        </label>
                                        <div class="row">
                                            @forelse ($producto->items->where('estado', 'disponible') as $item)
                                                <div class="col-md-6 form-group">
                                                    <label for="serial-existente-{{ $item->id }}">
                                                        Serie #{{ $loop->iteration }}
                                                    </label>
                                                    <input id="serial-existente-{{ $item->id }}" type="text"
                                                        name="seriales_existentes[{{ $item->id }}]"
                                                        class="form-control"
                                                        value="{{ $serialesExistentes[$item->id] ?? $item->numero_serie }}"
                                                        maxlength="255" required>
                                                </div>
                                            @empty
                                                <div class="col-12">
                                                    <p class="text-muted mb-2">No hay números de serie disponibles para editar.</p>
                                                </div>
                                            @endforelse
                                        </div>
                                        <small class="form-text text-muted">
                                            Solo se pueden corregir las series de unidades disponibles. Las series vendidas
                                            se conservan como parte del historial.
                                        </small>
                                    </div>
                                    <div class="form-group mt-3">
                                        <label class="font-weight-bold" for="unidades-agregar">
                                            <i class="bi bi-plus-circle text-info mr-1"></i>Agregar unidades al stock
                                        </label>
                                        <input id="unidades-agregar" type="number" class="form-control"
                                            min="0" value="{{ count($serialesNuevos) }}">
                                        <div id="seriales-nuevos" class="row mt-2">
                                            @foreach ($serialesNuevos as $indice => $serie)
                                                <div class="col-md-6 form-group">
                                                    <label for="serial-nuevo-{{ $indice }}">Nueva serie {{ $indice + 1 }}</label>
                                                    <input id="serial-nuevo-{{ $indice }}" type="text" name="seriales[]"
                                                        class="form-control" value="{{ $serie }}" maxlength="255" required>
                                                </div>
                                            @endforeach
                                        </div>
                                        <small class="form-text text-muted">
                                            Cada campo agrega una unidad y su número de serie correspondiente.
                                        </small>
                                    </div>
                                </div>

                                <!-- Columna Derecha - Imagen -->
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            <i class="bi bi-image text-info mr-1"></i>Imágenes del Producto
                                        </label>

                                        <div class="text-center mb-3 p-3 rounded" style="background: #f4f7f6;">
                                            <p class="small text-muted mb-2">Imágenes actuales:</p>
                                            <div class="row">
                                                @forelse ($producto->imagenes as $imagen)
                                                    <div class="col-6 mb-2">
                                                        <img src="{{ asset('storage/' . $imagen->ruta) }}"
                                                            alt="{{ $producto->nombre }} - imagen {{ $loop->iteration }}"
                                                            class="img-fluid rounded shadow"
                                                            style="max-height: 100px; object-fit: contain;">
                                                    </div>
                                                @empty
                                                    <div class="col-12">
                                                        <img src="{{ asset('assets/img/misc/placeholder.svg') }}"
                                                            alt="Sin imagen" class="img-fluid rounded shadow"
                                                            style="max-height: 100px; object-fit: contain;">
                                                    </div>
                                                @endforelse
                                            </div>
                                        </div>

                                        <!-- Input para nueva imagen -->
                                        <div class="custom-file mb-3">
                                            <input type="file" name="imagenes[]" multiple id="editar-imagen-producto"
                                                class="custom-file-input" accept="image/jpeg,image/png,image/jpg">
                                            <label class="custom-file-label" for="editar-imagen-producto">Agregar imágenes...</label>
                                            <small class="form-text text-muted d-block">
                                                <i class="bi bi-info-circle mr-1"></i>
                                                Formatos: JPG, JPEG, PNG. Máx. 2MB por imagen, hasta 10 por envío. Las nuevas imágenes se añaden a la galería.
                                            </small>
                                        </div>
                                        <div id="preview-editar-imagenes" class="row"></div>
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
        const cantidadUnidades = document.getElementById('unidades-agregar');
        const camposNuevasSeries = document.getElementById('seriales-nuevos');
        const seriesNuevasIniciales = @json($serialesNuevos);

        function actualizarCamposNuevasSeries() {
            const cantidad = Math.max(0, Number(cantidadUnidades.value) || 0);
            const actuales = Array.from(camposNuevasSeries.querySelectorAll('input')).map(input => input.value);
            camposNuevasSeries.replaceChildren();

            for (let indice = 0; indice < cantidad; indice++) {
                const columna = document.createElement('div');
                columna.className = 'col-md-6 form-group';
                const etiqueta = document.createElement('label');
                etiqueta.htmlFor = `serial-nuevo-${indice}`;
                etiqueta.textContent = `Nueva serie ${indice + 1}`;
                const campo = document.createElement('input');
                campo.id = `serial-nuevo-${indice}`;
                campo.name = 'seriales[]';
                campo.type = 'text';
                campo.maxLength = 255;
                campo.required = true;
                campo.className = 'form-control';
                campo.value = actuales[indice] ?? seriesNuevasIniciales[indice] ?? '';
                columna.append(etiqueta, campo);
                camposNuevasSeries.append(columna);
            }
        }

        cantidadUnidades.addEventListener('input', actualizarCamposNuevasSeries);

        document.getElementById('editar-imagen-producto').addEventListener('change', function() {
            this.nextElementSibling.textContent = this.files.length
                ? `${this.files.length} imágenes seleccionadas`
                : 'Agregar imágenes...';
            const previews = document.getElementById('preview-editar-imagenes');
            previews.replaceChildren();

            Array.from(this.files).forEach(file => {
                const column = document.createElement('div');
                column.className = 'col-6 mb-2';
                const image = document.createElement('img');
                image.src = URL.createObjectURL(file);
                image.alt = file.name;
                image.className = 'img-fluid rounded shadow';
                image.style.maxHeight = '100px';
                image.style.objectFit = 'contain';
                column.append(image);
                previews.append(column);
            });
        });
    </script>
@endsection
