@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>

        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title">DETALLE DEL <span class="text-cyan">CLIENTE</span></h1>
                    <p class="lead opacity-75 mt-4 text-white">
                        Información completa del cliente
                    </p>
                </div>
            </div>
        </div>
    </div>

    <section class="container mt-n5 pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-10" data-aos="fade-up">

                <div class="card shadow-lg border-0" style="border-radius:20px;">

                    <div class="card-header bg-white py-4">
                        <div class="d-flex justify-content-between align-items-center">

                            <h4 class="mb-0 font-weight-bold text-dark">
                                <i class="bi bi-person-circle text-info mr-2"></i>
                                Información del Cliente
                            </h4>

                            <a href="{{ route('admin.clientes.index') }}" class="btn btn-outline-secondary rounded-pill">
                                <i class="bi bi-arrow-left mr-2"></i>Volver
                            </a>

                        </div>
                    </div>

                    <div class="card-body p-5">

                        {{-- Pestañas: Información / Servicios / Compras --}}
                        <ul class="nav nav-tabs" id="clienteTabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" id="info-tab" data-toggle="tab" href="#info" role="tab"
                                    aria-controls="info" aria-selected="true">Información</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="servicios-tab" data-toggle="tab" href="#servicios" role="tab"
                                    aria-controls="servicios" aria-selected="false">Servicios
                                    <span class="badge badge-info ml-2">{{ $cliente->servicios_count }}</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="compras-tab" data-toggle="tab" href="#compras" role="tab"
                                    aria-controls="compras" aria-selected="false">Compras
                                    <span
                                        class="badge badge-secondary ml-2">{{ $cliente->cliente->pedidos_count ?? 0 }}</span>
                                </a>
                            </li>
                        </ul>

                        <div class="tab-content mt-4" id="clienteTabsContent">
                            <div class="tab-pane fade show active" id="info" role="tabpanel"
                                aria-labelledby="info-tab">

                                <div class="row">

                                    {{-- Avatar --}}
                                    <div class="col-md-4 text-center mb-4">

                                        <img src="{{ $cliente->avatar ? asset('storage/perfiles/clientes/' . $cliente->avatar) : asset('assets/img/default-user.png') }}"
                                            class="rounded-circle shadow"
                                            style="width:180px;height:180px;object-fit:cover;">

                                        <h4 class="mt-3 font-weight-bold text-dark">
                                            {{ $cliente->cliente->nombre }}
                                            {{ $cliente->cliente->apellido_paterno }}
                                        </h4>

                                    </div>

                                    {{-- Datos --}}
                                    <div class="col-md-8">

                                        <div class="row">

                                            <div class="col-md-6 mb-4">
                                                <label class="text-muted small text-uppercase font-weight-bold">ID</label>
                                                <p class="h5">#{{ $cliente->id }}</p>
                                            </div>

                                            <div class="col-md-6 mb-4">
                                                <label
                                                    class="text-muted small text-uppercase font-weight-bold">Email</label>
                                                <p class="h5">{{ $cliente->email }}</p>
                                            </div>

                                            <div class="col-md-6 mb-4">
                                                <label
                                                    class="text-muted small text-uppercase font-weight-bold">Teléfono</label>
                                                <p class="h5">{{ $cliente->cliente->telefono ?? 'No registrado' }}</p>
                                            </div>

                                            <div class="col-md-6 mb-4">
                                                <label
                                                    class="text-muted small text-uppercase font-weight-bold">Dirección</label>
                                                <p class="h5">{{ $cliente->cliente->direccion ?? 'No registrada' }}</p>
                                            </div>

                                            <div class="col-md-6 mb-4">
                                                <label class="text-muted small text-uppercase font-weight-bold">Servicios
                                                    Totales</label>
                                                <p class="h4 text-info font-weight-bold">
                                                    {{ $cliente->servicios_count }}
                                                </p>
                                            </div>

                                        </div>

                                    </div>

                                </div>

                                <hr>

                                <div class="row">

                                    <div class="col-md-6">
                                        <small class="text-muted">Creado:</small>
                                        <p>{{ $cliente->created_at->format('d/m/Y H:i') }}</p>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted">Actualizado:</small>
                                        <p>{{ $cliente->updated_at->format('d/m/Y H:i') }}</p>
                                    </div>

                                </div>

                            </div>

                            <div class="tab-pane fade" id="servicios" role="tabpanel" aria-labelledby="servicios-tab">

                                <h5 class="mb-3">Historial de Servicios</h5>
                                <livewire:admin.client-service-table :user-id="$cliente->id" />

                            </div>

                            <div class="tab-pane fade" id="compras" role="tabpanel" aria-labelledby="compras-tab">

                                <h5 class="mb-3">Compras / Pedidos</h5>
                                <livewire:admin.client-order-table :user-id="$cliente->id" />

                            </div>

                        </div>

                    </div>

                    <div class="card-footer bg-light d-flex justify-content-between">

                        <a href="{{ route('admin.clientes.index') }}"
                            class="btn btn-outline-secondary rounded-pill px-4">
                            Volver al listado
                        </a>

                        <div>

                            <a href="{{ route('admin.clientes.edit', $cliente->id) }}"
                                class="btn btn-warning rounded-pill px-4 mr-2">
                                Editar
                            </a>

                            <form action="{{ route('admin.clientes.destroy', $cliente->id) }}" method="POST"
                                class="d-inline">

                                @csrf
                                @method('DELETE')

                                <button class="btn btn-danger rounded-pill px-4">
                                    Eliminar
                                </button>

                            </form>

                        </div>

                    </div>

                </div>
            </div>
        </div>
    </section>
@endsection
