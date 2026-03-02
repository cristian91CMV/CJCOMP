@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title">GESTIÓN DE <span class="text-cyan">CLIENTES</span></h1>
                    <p class="lead opacity-75 mt-4 text-white">Control y administración de clientes del sistema.</p>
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

                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                        <i class="bi bi-exclamation-triangle-fill mr-2"></i>
                        <strong>Error:</strong>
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

                <div class="card shadow-lg border-0" style="border-radius: 20px; overflow: hidden;">
                    <div class="card-header bg-white py-4">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <h4 class="mb-0 font-weight-bold text-dark">
                                <i class="bi bi-people-fill text-info mr-2"></i>
                                Listado de Clientes
                            </h4>
                            <span class="d-none d-md-inline mx-3">—</span>
                            <a href="{{ route('admin.clientes.create') }}"
                                class="btn btn-info text-white rounded-pill px-4 shadow-sm font-weight-bold">
                                <i class="bi bi-plus-circle-fill mr-2"></i> NUEVO CLIENTE
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive p-4">
                            <table id="tablaClientes" class="table table-hover mb-0" style="width:100%">
                                <thead class="thead-dark">
                                    <tr>
                                        <th class="px-3">ID</th>
                                        <th>Avatar</th>
                                        <th>Nombre Completo</th>
                                        <th>Correo</th>
                                        <th>Teléfono</th>
                                        <th>Servicios</th>
                                        <th class="text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody style="background-color: #e0f2fe;">
                                    @foreach ($clientes as $cliente)
                                        <tr style="background-color: #e0f2fe;">
                                            <td class="px-3 align-middle text-dark font-weight-bold">{{ $cliente->id }}
                                            </td>
                                            <td class="align-middle text-center">
                                                <img src="{{ $cliente->avatar_url }}" alt="Avatar" class="rounded-circle"
                                                    style="width: 40px; height: 40px; object-fit: cover;">
                                            </td>
                                            <td class="align-middle">
                                                <strong class="text-dark">
                                                    {{ $cliente->cliente->nombre ?? $cliente->name }}
                                                    {{ $cliente->cliente->apellido_paterno ?? '' }}
                                                    {{ $cliente->cliente->apellido_materno ?? '' }}
                                                </strong>
                                            </td>
                                            <td class="align-middle text-dark">
                                                {{ $cliente->email }}
                                            </td>
                                            <td class="align-middle text-dark">
                                                {{ $cliente->cliente->telefono ?? '—' }}
                                            </td>
                                            <td class="align-middle text-center">
                                                <span
                                                    class="badge badge-info badge-pill px-3 py-2 text-white font-weight-bold">
                                                    {{ $cliente->servicios_count }}
                                                </span>
                                            </td>
                                            <td class="text-center align-middle">
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('admin.clientes.show', $cliente) }}"
                                                        class="btn btn-sm btn-outline-info border-0" title="Ver detalle">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="{{ route('admin.clientes.edit', $cliente) }}"
                                                        class="btn btn-sm btn-outline-warning border-0" title="Editar">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-sm btn-outline-danger border-0"
                                                        onclick="confirmarEliminacion('clientes', {{ $cliente->id }}, '{{ $cliente->cliente->nombre ?? $cliente->name }}')"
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
