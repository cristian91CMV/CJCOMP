@extends('layouts.base')

@section('contenido')
    @include('layouts.estilo')

    <div class="hero-custom">
        <div class="shape-blob" style="top: -100px; left: -100px;"></div>
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-10 hero-content" data-aos="fade-down">
                    <h1 class="hero-title">DETALLE DEL <span class="text-cyan">USUARIO</span></h1>
                </div>
            </div>
        </div>
    </div>

    <section class="container mt-n5 pb-5">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-8">
                <div class="card shadow-lg border-0" style="border-radius: 20px;">
                    <div class="card-header bg-white py-4">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <h4 class="mb-0 font-weight-bold text-dark">
                                <i class="bi bi-person-badge text-info mr-2"></i>{{ $usuario->name }}
                            </h4>
                            <div>
                                <a href="{{ route('admin.usuarios.edit', $usuario) }}"
                                    class="btn btn-warning btn-sm rounded-pill px-3 mr-2 shadow-sm">
                                    <i class="bi bi-pencil-square mr-1"></i>Editar
                                </a>
                                <a href="{{ route('admin.usuarios.index') }}"
                                    class="btn btn-outline-secondary btn-sm rounded-pill px-3 shadow-sm">
                                    <i class="bi bi-arrow-left mr-1"></i>Volver
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="card-body p-5">
                        <div class="row mb-4">
                            <div class="col-12 col-md-6">
                                <div class="info-box">
                                    <label class="text-muted small font-weight-bold">
                                        <i class="bi bi-person-badge text-info mr-1"></i>NOMBRE DE USUARIO
                                    </label>
                                    <p class="text-dark font-weight-bold">{{ $usuario->username ?? '-' }}</p>
                                </div>
                            </div>
                            <div class="col-12 col-md-6">
                                <div class="info-box">
                                    <label class="text-muted small font-weight-bold">
                                        <i class="bi bi-hash text-info mr-1"></i>ID
                                    </label>
                                    <p class="text-dark font-weight-bold">{{ $usuario->id }}</p>
                                </div>
                            </div>
                            <div class="col-12 col-md-6">
                                <div class="info-box">
                                    <label class="text-muted small font-weight-bold">
                                        <i class="bi bi-envelope text-info mr-1"></i>CORREO ELECTRÓNICO
                                    </label>
                                    <p class="text-dark font-weight-bold">{{ $usuario->email }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-12 col-md-6">
                                <div class="info-box">
                                    <label class="text-muted small font-weight-bold">
                                        <i class="bi bi-shield-lock text-info mr-1"></i>ROL
                                    </label>
                                    <div>
                                        @foreach ($usuario->roles as $rol)
                                            <span class="badge badge-info badge-pill px-3 py-2 text-white font-weight-bold">
                                                {{ match ($rol->name) { 'admin' => 'ADMINISTRADOR', 'tecnico' => 'TÉCNICO', 'cliente' => 'CLIENTE', default => strtoupper($rol->name) } }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-6">
                                <div class="info-box">
                                    <label class="text-muted small font-weight-bold">
                                        <i class="bi bi-calendar text-info mr-1"></i>FECHA DE CREACIÓN
                                    </label>
                                    <p class="text-dark font-weight-bold">{{ $usuario->created_at->format('d/m/Y H:i') }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="info-box">
                                    <label class="text-muted small font-weight-bold">
                                        <i class="bi bi-calendar-check text-info mr-1"></i>ÚLTIMA ACTUALIZACIÓN
                                    </label>
                                    <p class="text-dark font-weight-bold">{{ $usuario->updated_at->format('d/m/Y H:i') }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="text-center">
                            @if ($usuario->id !== auth()->id())
                                <button type="button" class="btn btn-danger rounded-pill px-4 shadow-sm font-weight-bold"
                                    onclick="confirmarEliminacion('usuarios', {{ $usuario->id }}, '{{ $usuario->name }}')">
                                    <i class="bi bi-trash mr-2"></i>ELIMINAR USUARIO
                                </button>
                            @else
                                <div class="alert alert-warning" role="alert">
                                    <i class="bi bi-info-circle mr-1"></i> No puedes eliminar tu propio usuario.
                                </div>
                            @endif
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
