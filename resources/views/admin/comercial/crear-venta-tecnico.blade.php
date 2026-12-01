@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="container text-center">
            <h1 class="hero-title">REGISTRAR <span class="text-cyan">VENTA PRESENCIAL</span></h1>
            <p class="lead text-white mt-3">Los precios y el stock se validan nuevamente al guardar.</p>
        </div>
    </div>

    <section class="container mt-n5 pb-5">
        <div class="card shadow-lg border-0" style="border-radius: 20px;">
            <div class="card-header bg-white py-4 d-flex justify-content-between align-items-center flex-wrap">
                <h4 class="mb-2 mb-md-0 font-weight-bold text-dark">
                    <i class="bi bi-cart-plus text-info mr-2"></i>Nueva venta
                </h4>
                <a href="{{ route('tecnico.ventas.index') }}" class="btn btn-outline-secondary rounded-pill">
                    <i class="bi bi-arrow-left mr-1"></i>Volver a ventas
                </a>
            </div>
            <div class="card-body p-4 p-md-5">
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if (session('generated_credentials'))
                    <div class="alert alert-warning" role="alert">
                        <strong>Credenciales temporales del cliente</strong>
                        <div>Correo: <code>{{ session('generated_credentials.email') }}</code></div>
                        <div>Contraseña: <code>{{ session('generated_credentials.password') }}</code></div>
                        <small>Entrégalas al cliente ahora; no se volverán a mostrar.</small>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <strong>No se pudo registrar la venta:</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($productos->isEmpty())
                    <div class="alert alert-warning">
                        No hay productos con stock disponible para vender.
                    </div>
                @endif

                <form action="{{ route('tecnico.ventas.store') }}" method="POST" id="point-of-sale-form">
                    @csrf
                    <div class="form-row">
                        <div class="form-group col-lg-6">
                            <label for="cliente_id" class="font-weight-bold">Cliente <span class="text-muted">(opcional)</span></label>
                            <select class="form-control" id="cliente_id" name="cliente_id">
                                <option value="">Venta sin cliente registrado</option>
                                @foreach ($clientes as $cliente)
                                    @php
                                        $clienteNombre = trim($cliente->nombre.' '.$cliente->apellido_paterno.' '.($cliente->apellido_materno ?? ''));
                                    @endphp
                                    <option value="{{ $cliente->id }}"
                                        data-razon-social="{{ $cliente->datosFiscales?->razon_social ?? $clienteNombre }}"
                                        data-nit="{{ $cliente->datosFiscales?->nit ?? $cliente->ci_nit ?? '0' }}"
                                        @selected(old('cliente_id', $selectedClienteId) == $cliente->id)>
                                        {{ $clienteNombre }} — {{ $cliente->user?->email }}
                                    </option>
                                @endforeach
                            </select>
                            <a class="btn btn-sm btn-outline-info mt-2"
                                href="{{ route('tecnico.clientes.create', ['context' => 'venta']) }}">
                                <i class="bi bi-person-plus mr-1"></i>Registrar cliente
                            </a>
                        </div>
                        <div class="form-group col-lg-6">
                            <label for="metodo_pago" class="font-weight-bold">Método de pago *</label>
                            <select class="form-control" id="metodo_pago" name="metodo_pago" required>
                                <option value="">Selecciona el método</option>
                                @foreach (['Efectivo', 'QR'] as $metodo)
                                    <option value="{{ $metodo }}" @selected(old('metodo_pago') === $metodo)>{{ $metodo }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <hr class="my-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                        <h5 class="font-weight-bold mb-2">Productos</h5>
                        <button type="button" class="btn btn-outline-info btn-sm" id="add-product-row" @disabled($productos->isEmpty())>
                            <i class="bi bi-plus-circle mr-1"></i>Agregar producto
                        </button>
                    </div>
                    <div id="product-rows"></div>
                    <div class="text-right h5 font-weight-bold mt-3">
                        Total: <span id="sale-total">0.00</span> Bs
                    </div>

                    <hr class="my-4">
                    <h5 class="font-weight-bold">Datos para factura</h5>
                    <p class="text-muted small">Si no se vincula un cliente o no se ingresan datos, la factura usará <strong>S/N</strong> automáticamente.</p>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="razon_social">Razón social</label>
                            <input class="form-control" id="razon_social" name="razon_social" maxlength="255"
                                value="{{ old('razon_social') }}">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="nit">NIT</label>
                            <input class="form-control" id="nit" name="nit" maxlength="30" value="{{ old('nit') }}">
                        </div>
                    </div>

                    <div class="text-right mt-4">
                        <a href="{{ route('tecnico.ventas.index') }}" class="btn btn-outline-secondary rounded-pill px-4 mr-2">Cancelar</a>
                        <button type="submit" class="btn btn-info text-white rounded-pill px-5" @disabled($productos->isEmpty())>
                            <i class="bi bi-check2-circle mr-1"></i>Registrar y confirmar venta
                        </button>
                    </div>
                </form>

                <template id="product-row-template">
                    <div class="form-row align-items-end border rounded p-3 mb-3 product-row">
                        <div class="form-group col-md-7 mb-md-0">
                            <label class="font-weight-bold">Producto *</label>
                            <select class="form-control product-select" required>
                                <option value="">Selecciona un producto</option>
                                @foreach ($productos as $producto)
                                    <option value="{{ $producto->id }}" data-price="{{ $producto->precio }}"
                                        data-stock="{{ $producto->stock_disponible }}">
                                        {{ $producto->nombre }}{{ $producto->marca ? ' — '.$producto->marca : '' }}
                                        ({{ number_format((float) $producto->precio, 2) }} Bs, disponibles: {{ $producto->stock_disponible }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-3 mb-md-0">
                            <label class="font-weight-bold">Cantidad *</label>
                            <input type="number" class="form-control product-quantity" min="1" value="1" required>
                        </div>
                        <div class="form-group col-md-2 mb-md-0">
                            <button type="button" class="btn btn-outline-danger btn-block remove-product-row" aria-label="Quitar producto">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </section>
@endsection

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.getElementById('product-rows');
            const template = document.getElementById('product-row-template');
            const total = document.getElementById('sale-total');
            const addButton = document.getElementById('add-product-row');
            const clientSelect = document.getElementById('cliente_id');
            const reasonInput = document.getElementById('razon_social');
            const nitInput = document.getElementById('nit');
            let nextIndex = 0;

            function updateTotal() {
                let amount = 0;
                rows.querySelectorAll('.product-row').forEach(function(row) {
                    const select = row.querySelector('.product-select');
                    const quantity = row.querySelector('.product-quantity');
                    const option = select.selectedOptions[0];
                    amount += Number(option?.dataset.price || 0) * Number(quantity.value || 0);
                });
                total.textContent = amount.toFixed(2);
            }

            function addRow(productId, quantity) {
                const fragment = template.content.cloneNode(true);
                const row = fragment.querySelector('.product-row');
                const select = row.querySelector('.product-select');
                const quantityInput = row.querySelector('.product-quantity');
                select.name = `detalles[${nextIndex}][producto_id]`;
                quantityInput.name = `detalles[${nextIndex}][cantidad]`;
                if (productId) select.value = productId;
                if (quantity) quantityInput.value = quantity;
                nextIndex += 1;
                rows.appendChild(fragment);
                updateTotal();
            }

            addButton.addEventListener('click', function() {
                addRow();
            });
            rows.addEventListener('change', updateTotal);
            rows.addEventListener('input', updateTotal);
            rows.addEventListener('click', function(event) {
                const button = event.target.closest('.remove-product-row');
                if (!button) return;
                button.closest('.product-row').remove();
                updateTotal();
            });
            clientSelect.addEventListener('change', function() {
                const option = clientSelect.selectedOptions[0];
                if (!option.value) {
                    reasonInput.value = 'S/N';
                    nitInput.value = 'S/N';
                    return;
                }
                reasonInput.value = option.dataset.razonSocial || '';
                nitInput.value = option.dataset.nit || '';
            });

            const previousDetails = @json(old('detalles', []));
            if (Array.isArray(previousDetails) && previousDetails.length > 0) {
                previousDetails.forEach(function(detail) {
                    addRow(detail.producto_id, detail.cantidad || 1);
                });
            } else if (@json($productos->isNotEmpty())) {
                addRow();
            }
            @if (old('cliente_id'))
                clientSelect.dispatchEvent(new Event('change'));
                reasonInput.value = @json(old('razon_social', ''));
                nitInput.value = @json(old('nit', ''));
            @endif
        });
    </script>
@endsection
