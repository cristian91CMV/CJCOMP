@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title">GESTIÓN DE <span class="text-cyan">SERVICIOS</span></h1>
                    <p class="lead opacity-75 mt-4 text-white">Control y seguimiento de servicios técnicos con actualización
                        en tiempo real.</p>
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
                                <i class="bi bi-tools text-info mr-2"></i>
                                Listado de Servicios
                            </h4>
                            <span class="d-none d-md-inline mx-3">—</span>
                            <a href="{{ route('admin.servicios.create') }}"
                                class="btn btn-info text-white rounded-pill px-4 shadow-sm font-weight-bold">
                                <i class="bi bi-plus-circle-fill mr-2"></i> NUEVO SERVICIO
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive p-4">
                            <table id="tablaServicios" class="table table-hover mb-0" style="width:100%">
                                <thead class="thead-dark">
                                    <tr>
                                        <th class="px-3">ID</th>
                                        <th>Servicio</th>
                                        <th>Cliente</th>
                                        <th>Estado</th>
                                        <th>Fecha Agendada</th>
                                        <th>Fecha Est. Entrega</th>
                                        <th>Fecha Finalización</th>
                                        <th>Costo</th>
                                        <th>Creado</th>
                                        <th class="text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody style="background-color: #e0f2fe;">
                                    @foreach ($servicios as $servicio)
                                        <tr style="background-color: #e0f2fe;">
                                            <td class="px-3 align-middle text-dark font-weight-bold">{{ $servicio->id }}
                                            </td>
                                            <td class="align-middle">
                                                <strong class="text-dark">{{ $servicio->nombre_servicio }}</strong>
                                            </td>
                                            <td class="align-middle text-dark">
                                                @if ($servicio->cliente)
                                                    {{ $servicio->cliente->nombre }}
                                                    {{ $servicio->cliente->apellido_paterno }}
                                                    {{ $servicio->cliente->apellido_materno ?? '' }}
                                                    <br>
                                                    <small
                                                        class="text-muted">{{ $servicio->cliente->user->email ?? '' }}</small>
                                                @else
                                                    <span class="text-muted">Sin cliente</span>
                                                @endif
                                            </td>
                                            <td class="align-middle">
                                                @php
                                                    $clases = [
                                                        'pendiente' => 'secondary',
                                                        'iniciado' => 'dark',
                                                        'en_progreso' => 'warning',
                                                        'completado' => 'success',
                                                        'finalizado' => 'danger',
                                                    ];
                                                    $clase = $clases[$servicio->estado] ?? 'secondary';
                                                @endphp
                                                <span
                                                    class="badge badge-{{ $clase }} badge-pill px-3 py-2 text-white font-weight-bold">
                                                    {{ strtoupper(str_replace('_', ' ', $servicio->estado)) }}
                                                </span>
                                            </td>
                                            <td class="align-middle text-dark">
                                                {{ $servicio->fecha_agendada ? \Carbon\Carbon::parse($servicio->fecha_agendada)->format('d/m/Y') : '-' }}
                                            </td>
                                            <td class="align-middle text-dark">
                                                {{ $servicio->fecha_estimada_entrega ? \Carbon\Carbon::parse($servicio->fecha_estimada_entrega)->format('d/m/Y') : '-' }}
                                            </td>
                                            <td class="align-middle text-dark">
                                                {{ $servicio->fecha_finalizacion ? \Carbon\Carbon::parse($servicio->fecha_finalizacion)->format('d/m/Y H:i') : '-' }}
                                            </td>
                                            <td class="align-middle font-weight-bold text-success">
                                                Bs {{ number_format($servicio->costo_servicio, 2) }}
                                            </td>
                                            <td class="align-middle small text-dark">
                                                {{ $servicio->created_at->format('d/m/Y') }}
                                            </td>
                                            <td class="text-center align-middle">
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('admin.servicios.show', $servicio) }}"
                                                        class="btn btn-sm btn-outline-info border-0" title="Ver detalle">
                                                        <i class="bi bi-eye"></i>
                                                    </a>

                                                    @if ($servicio->estado !== 'finalizado')
                                                        <a href="{{ route('admin.servicios.edit', $servicio) }}"
                                                            class="btn btn-sm btn-outline-warning border-0" title="Editar">
                                                            <i class="bi bi-pencil-square"></i>
                                                        </a>
                                                    @else
                                                        <a href="javascript:void(0)"
                                                            class="btn btn-sm btn-outline-danger border-0"
                                                            title="Generar PDF"
                                                            onclick="generarPDF('servicios', {{ $servicio->id }})">
                                                            <i class="bi bi-file-pdf"></i>
                                                        </a>
                                                    @endif
                                                    <button type="button" class="btn btn-sm btn-outline-danger border-0"
                                                        onclick="confirmarEliminacion('servicios', {{ $servicio->id }}, '{{ $servicio->nombre_servicio }}')"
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

    <!-- Formulario oculto para eliminar -->
    <form id="formEliminar" method="POST" style="display: none;">
        @csrf
        @method('DELETE')
    </form>
@endsection
