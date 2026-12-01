@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')
    <style>
        .sale-edit-line {
            border: 1px solid #dbe3ec;
            border-radius: 12px;
            padding: 1rem;
        }

        .sale-edit-summary {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 12px;
        }

        .sale-edit-total {
            color: #0e7490;
            font-size: 1.65rem;
            font-weight: 700;
        }

        .sale-edit-label {
            color: #334155;
            font-weight: 600;
        }
    </style>

    <section class="container py-4 py-md-5">
        <div class="d-flex justify-content-between align-items-start flex-wrap mb-4">
            <div class="mb-3">
                <span class="text-uppercase text-muted font-weight-bold small">Gestión de venta</span>
                <h1 class="h3 text-dark font-weight-bold mb-1">Editar venta #{{ $venta->id }}</h1>
                <p class="text-secondary mb-0">Solo se pueden editar ventas pendientes de aprobación.</p>
            </div>
            <a href="{{ route('admin.ventas.show', $venta) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left mr-1"></i> Volver al detalle
            </a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <i class="bi bi-exclamation-triangle mr-1"></i>{{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('admin.ventas.update', $venta) }}" method="POST" id="sale-edit-form">
            @csrf
            @method('PUT')
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h2 class="h5 text-dark font-weight-bold mb-0">
                        <i class="bi bi-box-seam text-info mr-2"></i>Productos de la venta
                    </h2>
                </div>
                <div class="card-body p-3 p-md-4">
                    <div class="row text-muted small font-weight-bold d-none d-md-flex mb-2 px-3">
                        <div class="col-md-6">PRODUCTO</div>
                        <div class="col-md-2">CANTIDAD</div>
                        <div class="col-md-2 text-right">PRECIO UNITARIO</div>
                        <div class="col-md-2 text-right">SUBTOTAL</div>
                    </div>
                    <div id="sale-lines">
                        @foreach ($venta->detalles as $index => $detalle)
                            <div class="sale-edit-line sale-line mb-3">
                                <div class="form-row align-items-end">
                                    <div class="form-group col-12 col-md-6 mb-md-0">
                                        <label class="sale-edit-label" for="product-{{ $index }}">Producto</label>
                                        <select id="product-{{ $index }}" name="detalles[{{ $index }}][producto_id]"
                                            class="form-control sale-product" required>
                                            @foreach ($productos as $producto)
                                                <option value="{{ $producto->id }}"
                                                    data-price="{{ $detalle->producto_id === $producto->id ? $detalle->precio_unitario : $producto->precio }}"
                                                    data-price-source="{{ $detalle->producto_id === $producto->id ? 'Precio registrado en la venta' : 'Precio actual' }}"
                                                    @selected($detalle->producto_id === $producto->id)>
                                                    {{ $producto->nombre }} — {{ number_format((float) $producto->precio, 2) }} Bs
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group col-6 col-md-2 mb-md-0">
                                        <label class="sale-edit-label" for="quantity-{{ $index }}">Cantidad</label>
                                        <input id="quantity-{{ $index }}" type="number"
                                            name="detalles[{{ $index }}][cantidad]" class="form-control sale-quantity"
                                            min="1" value="{{ $detalle->cantidad }}" required>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <div class="d-flex align-items-center justify-content-between justify-content-md-end">
                                            <div class="text-md-right mr-3">
                                                <span class="small text-muted d-block sale-price-source">
                                                    Precio registrado en la venta
                                                </span>
                                                <span class="text-dark font-weight-bold">
                                                    <span class="sale-unit-price">{{ number_format((float) $detalle->precio_unitario, 2) }}</span> Bs c/u
                                                </span>
                                                <span class="small text-secondary d-block">
                                                    Subtotal: <strong class="sale-line-subtotal text-dark">0.00 Bs</strong>
                                                </span>
                                            </div>
                                            <button type="button" class="btn btn-outline-danger remove-sale-line"
                                                aria-label="Quitar producto">
                                                <i class="bi bi-trash3 mr-1"></i><span class="d-none d-sm-inline">Quitar</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <template id="sale-line-template">
                        <div class="sale-edit-line sale-line mb-3">
                            <div class="form-row align-items-end">
                                <div class="form-group col-12 col-md-6 mb-md-0">
                                    <label class="sale-edit-label">Producto</label>
                                    <select class="form-control sale-product" data-name="producto_id" required>
                                        <option value="">Selecciona un producto</option>
                                        @foreach ($productos as $producto)
                                            <option value="{{ $producto->id }}"
                                                data-price="{{ $producto->precio }}"
                                                data-price-source="Precio actual">
                                                {{ $producto->nombre }} — {{ number_format((float) $producto->precio, 2) }} Bs
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-6 col-md-2 mb-md-0">
                                    <label class="sale-edit-label">Cantidad</label>
                                    <input type="number" class="form-control sale-quantity" data-name="cantidad"
                                        min="1" value="1" required>
                                </div>
                                <div class="col-6 col-md-4">
                                    <div class="d-flex align-items-center justify-content-between justify-content-md-end">
                                        <div class="text-md-right mr-3">
                                            <span class="small text-muted d-block sale-price-source">Precio actual</span>
                                            <span class="text-dark font-weight-bold">
                                                <span class="sale-unit-price">0.00</span> Bs c/u
                                            </span>
                                            <span class="small text-secondary d-block">
                                                Subtotal: <strong class="sale-line-subtotal text-dark">0.00 Bs</strong>
                                            </span>
                                        </div>
                                        <button type="button" class="btn btn-outline-danger remove-sale-line"
                                            aria-label="Quitar producto">
                                            <i class="bi bi-trash3 mr-1"></i><span class="d-none d-sm-inline">Quitar</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>

                    <button type="button" class="btn btn-outline-info mb-4" id="add-sale-line">
                        <i class="bi bi-plus-circle mr-1"></i>Agregar producto
                    </button>

                    <div class="sale-edit-summary p-3 p-md-4 d-flex justify-content-between align-items-center flex-wrap mb-4">
                        <div>
                            <div class="text-dark font-weight-bold">Total calculado</div>
                            <small class="text-secondary">Suma de cantidad por precio unitario mostrado.</small>
                        </div>
                        <div class="sale-edit-total"><span id="sale-total">0.00</span> Bs</div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="observaciones" class="sale-edit-label">Observaciones administrativas</label>
                        <textarea id="observaciones" name="observaciones" class="form-control" rows="3"
                            maxlength="5000">{{ old('observaciones', $venta->observaciones) }}</textarea>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-end">
                    <button type="submit" class="btn btn-info text-white">
                        <i class="bi bi-save mr-1"></i>Guardar cambios
                    </button>
                </div>
            </div>
        </form>
    </section>
@endsection

@section('js')
    <script>
        (function() {
            const list = document.getElementById('sale-lines');
            const template = document.getElementById('sale-line-template');
            const totalOutput = document.getElementById('sale-total');
            const addButton = document.getElementById('add-sale-line');
            let nextIndex = {{ $venta->detalles->count() }};

            if (!list || !template || !totalOutput || !addButton) return;

            const updateLine = function(line) {
                const product = line.querySelector('.sale-product');
                const quantity = line.querySelector('.sale-quantity');
                const option = product?.selectedOptions[0];
                const price = Number(option?.dataset.price || 0);
                const count = Number(quantity?.value || 0);
                const subtotal = price * count;

                line.querySelector('.sale-unit-price').textContent = price.toFixed(2);
                line.querySelector('.sale-price-source').textContent = option?.dataset.priceSource || 'Precio actual';
                line.querySelector('.sale-line-subtotal').textContent = subtotal.toFixed(2) + ' Bs';
                return subtotal;
            };

            const updateTotal = function() {
                const total = Array.from(list.querySelectorAll('.sale-line'))
                    .reduce(function(sum, line) {
                        return sum + updateLine(line);
                    }, 0);
                totalOutput.textContent = total.toFixed(2);
            };

            list.addEventListener('input', function(event) {
                if (event.target.matches('.sale-quantity')) updateTotal();
            });
            list.addEventListener('change', function(event) {
                if (event.target.matches('.sale-product')) updateTotal();
            });
            list.addEventListener('click', function(event) {
                const button = event.target.closest('.remove-sale-line');
                if (!button) return;
                if (list.querySelectorAll('.sale-line').length > 1) {
                    button.closest('.sale-line').remove();
                    updateTotal();
                }
            });
            addButton.addEventListener('click', function() {
                const fragment = template.content.cloneNode(true);
                fragment.querySelectorAll('[data-name]').forEach(function(input) {
                    input.name = 'detalles[' + nextIndex + '][' + input.dataset.name + ']';
                });
                nextIndex += 1;
                list.appendChild(fragment);
                updateTotal();
            });

            updateTotal();
        })();
    </script>
@endsection
