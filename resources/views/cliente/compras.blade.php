@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title"><span class="text-cyan">Mis compras</span></h1>
                    <p class="lead opacity-75 mt-4 text-white">Historial de compras confirmadas de tu cuenta.</p>
                </div>
            </div>
        </div>
    </div>

    <section class="container mt-n5 pb-5">
        @if ($facturaPendiente)
            <div class="modal fade" id="modalFacturaPendiente" tabindex="-1" role="dialog"
                aria-labelledby="modalFacturaPendienteTitulo" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
                        <div class="modal-header bg-info text-white">
                            <div>
                                <h5 class="modal-title font-weight-bold" id="modalFacturaPendienteTitulo">
                                    <i class="bi bi-receipt mr-2"></i>Datos de facturación
                                </h5>
                                <small>Compra #{{ $facturaPendiente->id }} aprobada</small>
                            </div>
                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body p-4">
                            <p class="text-muted">Verifica los datos antes de generar tu factura en PDF.</p>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <small class="text-muted d-block">Cliente</small>
                                    <strong>{{ $facturaPendiente->cliente?->user?->name ?? 'Cliente no vinculado' }}</strong>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <small class="text-muted d-block">Razón social</small>
                                    <strong>{{ $facturaPendiente->datosFiscales?->razon_social ?: 'Consumidor final' }}</strong>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <small class="text-muted d-block">NIT</small>
                                    <strong>{{ $facturaPendiente->datosFiscales?->nit ?: ($facturaPendiente->cliente?->ci_nit ?: '0') }}</strong>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <small class="text-muted d-block">Método de pago</small>
                                    <strong>{{ $facturaPendiente->metodo_pago ?: 'Yape' }}</strong>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-3">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Producto</th>
                                            <th class="text-center">Cantidad</th>
                                            <th class="text-right">Precio unitario</th>
                                            <th class="text-right">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($facturaPendiente->detalles as $detalle)
                                            <tr>
                                                <td>{{ $detalle->descripcion }}</td>
                                                <td class="text-center">{{ $detalle->cantidad }}</td>
                                                <td class="text-right">{{ number_format((float) $detalle->precio_unitario, 2) }} Bs</td>
                                                <td class="text-right">{{ number_format($detalle->cantidad * $detalle->precio_unitario, 2) }} Bs</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="3" class="text-right">Total</th>
                                            <th class="text-right">{{ number_format((float) $facturaPendiente->total, 2) }} Bs</th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <form action="{{ route('cliente.compras.facturar', $facturaPendiente) }}" method="POST"
                                target="_blank" data-swal-confirm="Se generará y descargará la factura PDF de esta compra."
                                data-swal-title="¿Generar factura?">
                                @csrf
                                <button type="submit" class="btn btn-info text-white btn-block rounded-pill">
                                    <i class="bi bi-file-earmark-pdf mr-2"></i>Facturar y descargar PDF
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="row">
            <div class="col-12" data-aos="fade-up">
                <div class="card shadow-lg border-0" style="border-radius: 20px; overflow: hidden;">
                    <div class="card-header bg-white py-4">
                        <h4 class="mb-0 font-weight-bold text-dark">
                            <i class="bi bi-bag-check-fill text-info mr-2"></i>
                            Compras confirmadas
                        </h4>
                    </div>
                    <div class="card-body p-0">
                        <div class="p-4">
                            <livewire:client.purchase-table />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('js')
    <script>
        document.addEventListener('submit', function(event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.matches('form[data-swal-confirm]')) return;
            if (form.dataset.confirmed === 'true') return;

            event.preventDefault();
            Swal.fire({
                icon: 'question',
                title: form.dataset.swalTitle,
                text: form.dataset.swalConfirm,
                showCancelButton: true,
                confirmButtonText: form.dataset.swalButton || 'Continuar',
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

        document.addEventListener('DOMContentLoaded', function() {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Listo',
                    text: @json(session('success')),
                    confirmButtonColor: '#06b6d4'
                });
            @endif
            @if ($errors->any())
                Swal.fire({
                    icon: 'error',
                    title: 'No se pudo completar la acción',
                    text: @json($errors->first()),
                    confirmButtonColor: '#06b6d4'
                });
            @endif

            @if ($facturaPendiente)
                $('#modalFacturaPendiente').modal('show');
            @endif
        });
    </script>
@endsection
