@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')
    <style>
        .sales-stat-icon {
            align-items: center;
            border-radius: 50%;
            display: inline-flex;
            height: 44px;
            justify-content: center;
            width: 44px;
        }

        .sales-listing .table thead th {
            background: #f1f5f9;
            border-bottom: 1px solid #cbd5e1;
            color: #334155;
            font-size: .82rem;
            font-weight: 700;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .sales-listing .table td {
            color: #334155;
            vertical-align: middle;
        }

        .sales-listing .text-muted {
            color: #64748b !important;
        }

        .sales-listing .table-responsive {
            border-radius: 10px;
        }

        .monthly-report-form {
            gap: 7px;
        }

        .monthly-report-form input[type="month"] {
            min-width: 150px;
        }
    </style>

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title"><span class="text-cyan">Ventas</span></h1>
                    <p class="lead opacity-75 mt-4 text-white">
                        {{ $isTechnician ? 'Registra ventas presenciales y revisa comprobantes de tus clientes.' : 'Ventas de productos registradas para tus clientes.' }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <section class="container mt-n5 pb-5">
        <div class="row">
            <div class="col-12 col-sm-6 col-xl-3 mb-3">
                <div class="card h-100 border-0 shadow-sm" style="border-radius: 16px;">
                    <div class="card-body d-flex align-items-center">
                        <div class="sales-stat-icon bg-warning text-white mr-3"><i class="bi bi-hourglass-split"></i></div>
                        <div>
                            <div class="text-muted small">Pendientes de aprobación</div>
                            <div class="h4 font-weight-bold mb-0">{{ $ventasPendientes }}</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3 mb-3">
                <div class="card h-100 border-0 shadow-sm" style="border-radius: 16px;">
                    <div class="card-body d-flex align-items-center">
                        <div class="sales-stat-icon bg-success text-white mr-3"><i class="bi bi-bag-check"></i></div>
                        <div>
                            <div class="text-muted small">Ventas confirmadas</div>
                            <div class="h4 font-weight-bold mb-0">{{ $ventasConfirmadas }}</div>
                        </div>
                    </div>
                </div>
            </div>
            @unless ($isTechnician)
            <div class="col-12 col-sm-6 col-xl-3 mb-3">
                <div class="card h-100 border-0 shadow-sm" style="border-radius: 16px;">
                    <div class="card-body d-flex align-items-center">
                        <div class="sales-stat-icon bg-danger text-white mr-3"><i class="bi bi-x-circle"></i></div>
                        <div>
                            <div class="text-muted small">Ventas anuladas</div>
                            <div class="h4 font-weight-bold mb-0">{{ $ventasAnuladas }}</div>
                        </div>
                    </div>
                </div>
            </div>
            @endunless
            <div class="col-12 col-sm-6 col-xl-3 mb-3">
                <div class="card h-100 border-0 shadow-sm" style="border-radius: 16px;">
                    <div class="card-body d-flex align-items-center">
                        <div class="sales-stat-icon bg-info text-white mr-3"><i class="bi bi-cash-stack"></i></div>
                        <div>
                            <div class="text-muted small">Ingresos confirmados</div>
                            <div class="h4 font-weight-bold mb-0">{{ number_format((float) $ingresosConfirmados, 2) }} Bs</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12" data-aos="fade-up">
                <div class="card shadow-lg border-0" style="border-radius: 20px; overflow: hidden;">
                    <div class="card-header bg-white py-4">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div>
                                <h4 class="mb-1 font-weight-bold text-dark">
                                    <i class="bi bi-receipt text-info mr-2"></i>Listado de ventas
                                </h4>
                                <small class="text-secondary">
                                    {{ $isTechnician ? 'Consulta las ventas que registraste y revisa las compras pendientes de comprobante.' : 'Revisa comprobantes, estados y actividad de compra de tus clientes.' }}
                                </small>
                            </div>
                            <div class="d-flex flex-wrap align-items-center mt-3 mt-xl-0">
                                @if ($isTechnician)
                                    <a href="{{ route('tecnico.ventas.create') }}" class="btn btn-info text-white mr-2 mb-2">
                                        <i class="bi bi-cart-plus mr-1"></i>Registrar venta
                                    </a>
                                @endif
                                <span class="badge badge-light border px-3 py-2 mr-2 mb-2 mb-xl-0">
                                    <i class="bi bi-bell text-info mr-1"></i> Las compras nuevas aparecen en notificaciones
                                </span>
                                @unless ($isTechnician)
                                <form
                                    action="{{ route('admin.ventas.reportes.mensual') }}"
                                    method="GET"
                                    target="_blank"
                                    rel="noopener"
                                    class="monthly-report-form d-flex flex-wrap align-items-center"
                                    aria-label="Generar reporte mensual de ventas"
                                >
                                    <label for="sales-report-month" class="sr-only">Mes del reporte</label>
                                    <input
                                        id="sales-report-month"
                                        type="month"
                                        name="month"
                                        value="{{ now()->format('Y-m') }}"
                                        class="form-control form-control-sm"
                                        required
                                    >
                                    <button type="submit" name="download" value="0" class="btn btn-sm btn-outline-info">
                                        <i class="bi bi-file-earmark-pdf mr-1"></i>Ver PDF
                                    </button>
                                    <button type="submit" name="download" value="1" class="btn btn-sm btn-info text-white">
                                        <i class="bi bi-download mr-1"></i>Descargar
                                    </button>
                                </form>
                                @endunless
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="p-3 p-md-4 sales-listing">
                            <livewire:admin.sale-table />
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
                icon: form.dataset.swalIcon || 'question',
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
                    form.requestSubmit();
                }
            });
        });

        document.addEventListener('change', function(event) {
            if (!event.target.matches('select[name="motivo_anulacion"]')) return;
            const form = event.target.closest('form');
            const observations = form.querySelector('textarea[name="observaciones_anulacion"]');
            if (observations) observations.required = event.target.value === 'otro';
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

        });
    </script>
@endsection
