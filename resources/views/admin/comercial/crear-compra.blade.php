@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="container py-4">
        <div class="mb-4">
            <a href="{{ route('admin.compras.index') }}" class="btn btn-outline-light rounded-pill mb-3">
                <i class="bi bi-arrow-left mr-1"></i> Compras
            </a>
            <h1 class="text-white">Registrar compra de proveedor</h1>
            <p class="text-muted">Cada unidad debe tener su propio número de serie.</p>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form action="{{ route('admin.compras.store') }}" method="POST">
            @csrf
            <div class="card shadow border-0 mb-4">
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="razon_social">Razón social del proveedor</label>
                            <input id="razon_social" name="razon_social" class="form-control" value="{{ old('razon_social') }}" required maxlength="255">
                        </div>
                        <div class="form-group col-md-3">
                            <label for="nit">NIT</label>
                            <input id="nit" name="nit" class="form-control" value="{{ old('nit') }}" maxlength="30">
                        </div>
                        <div class="form-group col-md-3">
                            <label for="fecha">Fecha</label>
                            <input id="fecha" type="datetime-local" name="fecha" class="form-control"
                                value="{{ old('fecha', now()->format('Y-m-d\TH:i')) }}" required>
                        </div>
                    </div>
                </div>
            </div>

            <div id="detalles-compra">
                <div class="card shadow border-0 mb-3 detalle-compra">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <strong>Producto de la compra</strong>
                        <button type="button" class="btn btn-sm btn-outline-danger quitar-detalle" aria-label="Quitar producto">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>Producto</label>
                                <select name="detalles[0][producto_id]" class="form-control" required>
                                    <option value="">Selecciona un producto</option>
                                    @foreach ($productos as $producto)
                                        <option value="{{ $producto->id }}">{{ $producto->nombre }}{{ $producto->marca ? ' — '.$producto->marca : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-3">
                                <label>Cantidad</label>
                                <input name="detalles[0][cantidad_compra]" type="number" min="1" class="form-control cantidad-compra" value="1" required>
                            </div>
                            <div class="form-group col-md-3">
                                <label>Costo unitario (Bs)</label>
                                <input name="detalles[0][costo_compra]" type="number" min="0" step="0.01" class="form-control" required>
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label>Números de serie (uno por línea)</label>
                            <textarea name="detalles[0][seriales]" rows="3" class="form-control" required placeholder="71M0XE001276"></textarea>
                            <small class="form-text text-muted">Ingresa tantos números únicos como indique la cantidad.</small>
                        </div>
                    </div>
                </div>
            </div>

            <template id="detalle-compra-template">
                <div class="card shadow border-0 mb-3 detalle-compra">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <strong>Producto de la compra</strong>
                        <button type="button" class="btn btn-sm btn-outline-danger quitar-detalle" aria-label="Quitar producto">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>Producto</label>
                                <select name="detalles[__INDEX__][producto_id]" class="form-control" required>
                                    <option value="">Selecciona un producto</option>
                                    @foreach ($productos as $producto)
                                        <option value="{{ $producto->id }}">{{ $producto->nombre }}{{ $producto->marca ? ' — '.$producto->marca : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-3">
                                <label>Cantidad</label>
                                <input name="detalles[__INDEX__][cantidad_compra]" type="number" min="1" class="form-control cantidad-compra" value="1" required>
                            </div>
                            <div class="form-group col-md-3">
                                <label>Costo unitario (Bs)</label>
                                <input name="detalles[__INDEX__][costo_compra]" type="number" min="0" step="0.01" class="form-control" required>
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label>Números de serie (uno por línea)</label>
                            <textarea name="detalles[__INDEX__][seriales]" rows="3" class="form-control" required></textarea>
                            <small class="form-text text-muted">Ingresa tantos números únicos como indique la cantidad.</small>
                        </div>
                    </div>
                </div>
            </template>

            <div class="d-flex justify-content-between flex-wrap">
                <button type="button" id="agregar-detalle" class="btn btn-outline-info rounded-pill mb-3">
                    <i class="bi bi-plus-circle mr-1"></i> Agregar otro producto
                </button>
                <button type="submit" class="btn btn-success rounded-pill mb-3">
                    <i class="bi bi-save mr-1"></i> Registrar compra y entrada al inventario
                </button>
            </div>
        </form>
    </div>
@endsection

@section('js')
    <script>
        (() => {
            const container = document.getElementById('detalles-compra');
            const template = document.getElementById('detalle-compra-template');
            let nextIndex = 1;

            document.getElementById('agregar-detalle').addEventListener('click', () => {
                container.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', nextIndex++));
            });

            container.addEventListener('click', (event) => {
                const button = event.target.closest('.quitar-detalle');
                if (button && container.querySelectorAll('.detalle-compra').length > 1) {
                    button.closest('.detalle-compra').remove();
                }
            });
        })();
    </script>
@endsection
